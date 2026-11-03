<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 40px 46px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1f2937; line-height: 1.45; }
    h1 { font-size: 24px; margin: 0; color: #111827; }
    h2 { font-size: 11px; text-transform: uppercase; letter-spacing: 1.5px; color: #4338ca; border-bottom: 1px solid #e5e7eb; padding-bottom: 3px; margin: 20px 0 8px; }
    .muted { color: #6b7280; }
    .role { margin-bottom: 10px; }
    .skill { display: inline-block; background: #eef2ff; color: #3730a3; padding: 2px 7px; margin: 0 4px 4px 0; border-radius: 3px; }
</style>
</head>
<body>
<h1>{{ $values['full_name'] }}</h1>
<div class="muted">
    {{ $values['location'] }} · {{ $values['email'] }} · {{ $values['phone'] }}
    @if ($values['profile_url']) · {{ $values['profile_url'] }} @endif
</div>

<h2>Profile</h2>
<p>{{ $values['summary'] }}</p>

<h2>Experience</h2>
@foreach ($values['work_history'] as $role)
    <div class="role">
        <strong>{{ $role['job_title'] }}</strong>, {{ $role['employer'] }}
        <span class="muted">({{ $role['start_date'] }} – {{ $role['end_date'] }})</span><br>
        {{ $role['highlights'] }}
    </div>
@endforeach

<h2>Education</h2>
@foreach ($values['education'] as $education)
    <div>{{ $education['qualification'] }} {{ $education['field_of_study'] }}, {{ $education['institution'] }} <span class="muted">({{ $education['graduation_year'] }})</span></div>
@endforeach

<h2>Skills</h2>
@foreach ($values['skills'] as $skill)
    <span class="skill">{{ $skill }}</span>
@endforeach

<p class="muted" style="margin-top: 30px; font-size: 9px;">Fictional candidate created for the ExtractIQ demo.</p>
</body>
</html>
