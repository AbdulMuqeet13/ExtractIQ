export type UserRole = 'admin' | 'member';

export type User = {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    isAdmin: boolean;
    isDemo: boolean;
};

export type Auth = {
    user: User | null;
};
