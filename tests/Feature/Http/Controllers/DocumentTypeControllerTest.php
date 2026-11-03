<?php

use App\Actions\DocumentTypes\ProvisionBuiltinDocumentTypes;
use App\Enums\FieldDataType;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\DocumentTypeField;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function purchaseOrderPayload(array $overrides = []): array
{
    return [
        'name' => 'Purchase order',
        'description' => 'Orders we send to suppliers.',
        'minutes_per_document' => 7,
        'fields' => [
            ['key' => 'po_number', 'label' => 'PO number', 'data_type' => 'text', 'is_required' => true, 'description' => 'Printed top right.'],
            ['key' => 'line_items', 'label' => 'Lines', 'data_type' => 'table', 'is_required' => false, 'columns' => [
                ['key' => 'sku', 'label' => 'SKU', 'data_type' => 'text'],
                ['key' => 'amount', 'label' => 'Amount', 'data_type' => 'currency'],
            ]],
            ['key' => 'subtotal', 'label' => 'Subtotal', 'data_type' => 'currency', 'is_required' => false],
        ],
        'business_rules' => [
            ['rule' => 'line_items_sum_to_subtotal', 'fields' => ['line_items' => 'line_items', 'amount_column' => 'amount', 'subtotal' => 'subtotal']],
        ],
        ...$overrides,
    ];
}

function ownedDocumentType(User $owner): DocumentType
{
    $documentType = DocumentType::factory()->for($owner)->create(['name' => 'Delivery note', 'slug' => 'delivery-note']);
    DocumentTypeField::factory()->for($documentType)->create(['key' => 'note_number', 'label' => 'Note number', 'position' => 0]);
    DocumentTypeField::factory()->for($documentType)->create(['key' => 'delivered_on', 'label' => 'Delivered on', 'data_type' => FieldDataType::Date, 'position' => 1]);

    return $documentType->load('fields');
}

describe('index', function () {
    it('redirects guests to the login page', function () {
        $this->get(route('document-types.index'))->assertRedirect(route('login'));
    });

    it('lists only the signed in user\'s types with built-ins first', function () {
        $user = User::factory()->create();
        app(ProvisionBuiltinDocumentTypes::class)->handle($user);
        DocumentType::factory()->for($user)->create(['name' => 'Bill of lading']);
        DocumentType::factory()->create(['name' => 'Someone else\'s type']);

        $this->actingAs($user)
            ->get(route('document-types.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('document-types/index')
                ->has('documentTypes', 4)
                ->where('documentTypes.0.name', 'CV / Resume')
                ->where('documentTypes.0.is_builtin', true)
                ->where('documentTypes.3.name', 'Bill of lading')
                ->where('documentTypes.3.is_builtin', false));
    });
});

describe('store', function () {
    it('creates a document type with ordered fields and checks', function () {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('document-types.store'), purchaseOrderPayload());

        $documentType = $user->documentTypes()->with('fields')->sole();
        $response->assertRedirect(route('document-types.edit', $documentType))
            ->assertInertiaFlash('toast.message', 'Purchase order created.');
        expect($documentType)
            ->slug->toBe('purchase-order')
            ->minutes_per_document->toBe(7)
            ->builtin_key->toBeNull()
            ->business_rules->toBe([
                ['rule' => 'line_items_sum_to_subtotal', 'fields' => ['line_items' => 'line_items', 'amount_column' => 'amount', 'subtotal' => 'subtotal']],
            ]);
        expect($documentType->fields->pluck('key')->all())->toBe(['po_number', 'line_items', 'subtotal'])
            ->and($documentType->fields[0]->is_required)->toBeTrue()
            ->and($documentType->fields[1]->columns)->toBe([
                ['key' => 'sku', 'label' => 'SKU', 'data_type' => 'text', 'description' => null],
                ['key' => 'amount', 'label' => 'Amount', 'data_type' => 'currency', 'description' => null],
            ])
            ->and($documentType->fields[2]->columns)->toBeNull();
    });

    it('gives a duplicate name a unique slug', function () {
        $user = User::factory()->create();
        DocumentType::factory()->for($user)->create(['name' => 'Purchase order', 'slug' => 'purchase-order']);

        $this->actingAs($user)->post(route('document-types.store'), purchaseOrderPayload());

        expect($user->documentTypes()->pluck('slug')->sort()->values()->all())->toBe(['purchase-order', 'purchase-order-2']);
    });

    it('rejects invalid field definitions', function (array $fieldOverrides, string $errorKey, string $message) {
        $payload = purchaseOrderPayload(['business_rules' => []]);
        $payload['fields'][0] = [...$payload['fields'][0], ...$fieldOverrides];

        $this->actingAs(User::factory()->create())
            ->post(route('document-types.store'), $payload)
            ->assertSessionHasErrors([$errorKey => $message]);

        expect(DocumentType::query()->count())->toBe(0);
    })->with([
        'key with spaces' => [['key' => 'PO Number'], 'fields.0.key', 'Keys use lowercase letters, numbers and underscores, starting with a letter.'],
        'duplicate key' => [['key' => 'subtotal'], 'fields.0.key', 'Each field needs a unique key.'],
        'table without columns' => [['data_type' => 'table', 'columns' => []], 'fields.0.columns', 'Tables need at least one column.'],
        'unknown type' => [['data_type' => 'signature'], 'fields.0.data_type', 'The selected type is invalid.'],
    ]);

    it('requires at least one field', function () {
        $this->actingAs(User::factory()->create())
            ->post(route('document-types.store'), purchaseOrderPayload(['fields' => [], 'business_rules' => []]))
            ->assertSessionHasErrors(['fields' => 'Add at least one field.']);
    });

    it('rejects duplicate column keys within a table', function () {
        $payload = purchaseOrderPayload(['business_rules' => []]);
        $payload['fields'][1]['columns'][1]['key'] = 'sku';

        $this->actingAs(User::factory()->create())
            ->post(route('document-types.store'), $payload)
            ->assertSessionHasErrors(['fields.1.columns.1.key' => 'Each column needs a unique key.']);
    });

    it('rejects a check mapped to a field of the wrong type', function () {
        $payload = purchaseOrderPayload();
        $payload['business_rules'][0]['fields']['subtotal'] = 'po_number';

        $this->actingAs(User::factory()->create())
            ->post(route('document-types.store'), $payload)
            ->assertSessionHasErrors(['business_rules.0.fields.subtotal' => 'Choose a currency amount or number field.']);
    });

    it('rejects a check mapped to a column that is not numeric', function () {
        $payload = purchaseOrderPayload();
        $payload['business_rules'][0]['fields']['amount_column'] = 'sku';

        $this->actingAs(User::factory()->create())
            ->post(route('document-types.store'), $payload)
            ->assertSessionHasErrors(['business_rules.0.fields.amount_column' => 'Choose a currency amount or number column from the line items table.']);
    });

    it('does not accept field ids when creating', function () {
        $payload = purchaseOrderPayload();
        $payload['fields'][0]['id'] = DocumentTypeField::factory()->create()->id;

        $this->actingAs(User::factory()->create())
            ->post(route('document-types.store'), $payload)
            ->assertSessionHasErrors('fields.0.id');
    });
});

describe('edit', function () {
    it('renders the builder with a schema preview', function () {
        $user = User::factory()->create();
        $documentType = ownedDocumentType($user);

        $this->actingAs($user)
            ->get(route('document-types.edit', $documentType))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('document-types/edit')
                ->where('documentType.name', 'Delivery note')
                ->has('documentType.fields', 2)
                ->where('schemaPreview.required', ['note_number', 'delivered_on'])
                ->has('dataTypes', 7)
                ->has('businessRules', 3));
    });

    it('hides other workspaces\' types', function () {
        $documentType = ownedDocumentType(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->get(route('document-types.edit', $documentType))
            ->assertNotFound();
    });
});

describe('update', function () {
    it('keeps, renames, reorders and removes fields', function () {
        $user = User::factory()->create();
        $documentType = ownedDocumentType($user);
        [$noteNumber, $deliveredOn] = $documentType->fields;

        $this->actingAs($user)
            ->from(route('document-types.edit', $documentType))
            ->put(route('document-types.update', $documentType), [
                'name' => 'Delivery note',
                'minutes_per_document' => 4,
                'fields' => [
                    ['id' => $deliveredOn->id, 'key' => 'note_number', 'label' => 'Delivered on', 'data_type' => 'date'],
                    ['key' => 'carrier', 'label' => 'Carrier', 'data_type' => 'text'],
                ],
            ])
            ->assertRedirect(route('document-types.edit', $documentType))
            ->assertInertiaFlash('toast.message', 'Changes saved.');

        $fields = $documentType->fresh()->fields;
        expect($fields->pluck('key')->all())->toBe(['note_number', 'carrier'])
            ->and($fields[0]->id)->toBe($deliveredOn->id)
            ->and($fields->pluck('position')->all())->toBe([0, 1]);
        $this->assertModelMissing($noteNumber);
    });

    it('rejects field ids from another document type', function () {
        $user = User::factory()->create();
        $documentType = ownedDocumentType($user);
        $foreignField = DocumentTypeField::factory()->create();

        $this->actingAs($user)
            ->put(route('document-types.update', $documentType), [
                'name' => 'Delivery note',
                'minutes_per_document' => 4,
                'fields' => [['id' => $foreignField->id, 'key' => 'stolen', 'label' => 'Stolen', 'data_type' => 'text']],
            ])
            ->assertSessionHasErrors('fields.0.id');

        expect($foreignField->fresh()->key)->not->toBe('stolen');
    });

    it('hides other workspaces\' types', function () {
        $documentType = ownedDocumentType(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->put(route('document-types.update', $documentType), purchaseOrderPayload())
            ->assertNotFound();

        expect($documentType->fresh()->name)->toBe('Delivery note');
    });
});

describe('destroy', function () {
    it('deletes a custom document type and its fields', function () {
        $user = User::factory()->create();
        $documentType = ownedDocumentType($user);

        $this->actingAs($user)
            ->delete(route('document-types.destroy', $documentType))
            ->assertRedirect(route('document-types.index'));

        $this->assertModelMissing($documentType);
        expect(DocumentTypeField::query()->where('document_type_id', $documentType->id)->exists())->toBeFalse();
    });

    it('refuses to delete a built-in type', function () {
        $user = User::factory()->create();
        $documentType = DocumentType::factory()->for($user)->builtin()->create();

        $this->actingAs($user)
            ->delete(route('document-types.destroy', $documentType))
            ->assertForbidden();

        $this->assertModelExists($documentType);
    });

    it('hides other workspaces\' types', function () {
        $documentType = ownedDocumentType(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->delete(route('document-types.destroy', $documentType))
            ->assertNotFound();

        $this->assertModelExists($documentType);
    });
});

it('refuses to delete a document type that still has documents', function () {
    $user = User::factory()->create();
    $documentType = DocumentType::factory()->for($user)->create();
    Document::factory()->for($user)->create(['document_type_id' => $documentType->id]);

    $this->actingAs($user)
        ->delete(route('document-types.destroy', $documentType))
        ->assertForbidden();

    $this->assertModelExists($documentType);
});
