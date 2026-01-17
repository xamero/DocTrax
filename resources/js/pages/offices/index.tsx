import { Head, Link, router } from '@inertiajs/react';
import { Plus, Building2, Edit, Trash2, Search } from 'lucide-react';
import { useState, useEffect } from 'react';

import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/card';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
    {
        title: 'Offices',
        href: '/offices',
    },
];

interface Office {
    id: number;
    code: string;
    name: string;
    acronym?: string;
    description?: string;
    is_active: boolean;
    display_order: number;
}

interface Props {
    offices: Office[];
    filters?: {
        is_active?: boolean;
        search?: string;
    };
}

export default function OfficesIndex({ offices, filters = {} }: Props) {
    const [search, setSearch] = useState(filters.search || '');

    // Sync search state with URL params on mount
    useEffect(() => {
        const urlSearch = new URLSearchParams(window.location.search).get('search') || '';
        if (urlSearch && urlSearch !== search) {
            setSearch(urlSearch);
        }
    }, []);

    const handleSearch = (e: React.FormEvent) => {
        e.preventDefault();
        router.get('/offices', search ? { search } : {}, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleDelete = (office: Office) => {
        if (confirm(`Are you sure you want to delete office "${office.name}"?`)) {
            router.delete(`/offices/${office.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    // Show success message (you can add toast notification here)
                },
            });
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Offices" />

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto px-6 py-8">
                {/* Header */}
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Offices</h1>
                        <p className="text-muted-foreground">Manage office configurations</p>
                    </div>
                    <Link href="/offices/create">
                        <Button>
                            <Plus className="mr-2 h-4 w-4" />
                            Create Office
                        </Button>
                    </Link>
                </div>

                {/* Search */}
                <form onSubmit={handleSearch} className="flex gap-2">
                    <div className="relative flex-1">
                        <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            type="search"
                            placeholder="Search by code, name, or acronym..."
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            className="pl-9"
                        />
                    </div>
                    <Button type="submit" variant="outline">
                        Search
                    </Button>
                </form>

                {/* Offices List */}
                {offices.length === 0 ? (
                    <Card>
                        <CardContent className="flex flex-col items-center justify-center py-12">
                            <Building2 className="h-12 w-12 text-muted-foreground mb-4" />
                            <h3 className="text-lg font-semibold mb-2">No offices found</h3>
                            <p className="text-muted-foreground text-center mb-4">
                                Get started by creating your first office.
                            </p>
                            <Link href="/offices/create">
                                <Button>
                                    <Plus className="mr-2 h-4 w-4" />
                                    Create Office
                                </Button>
                            </Link>
                        </CardContent>
                    </Card>
                ) : (
                    <div className="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                        {offices.map((office) => (
                            <Card key={office.id} className="h-full transition-shadow hover:shadow-md hover:border-primary/50">
                                <CardHeader>
                                    <div className="flex items-start justify-between">
                                        <div className="flex-1">
                                            <CardTitle className="flex items-center gap-2">
                                                {office.name}
                                                {!office.is_active && (
                                                    <Badge variant="outline" className="text-xs">
                                                        Inactive
                                                    </Badge>
                                                )}
                                            </CardTitle>
                                            <CardDescription className="mt-1">
                                                {office.code}
                                                {office.acronym && ` • ${office.acronym}`}
                                            </CardDescription>
                                        </div>
                                    </div>
                                </CardHeader>
                                <CardContent className="flex flex-col gap-4">
                                    {office.description && (
                                        <p className="text-sm text-muted-foreground line-clamp-2">
                                            {office.description}
                                        </p>
                                    )}

                                    <div className="space-y-2">
                                        <div className="flex items-center gap-2">
                                            <span className="text-sm font-medium">Display Order:</span>
                                            <span className="text-sm text-muted-foreground">{office.display_order}</span>
                                        </div>
                                    </div>

                                    <div className="flex gap-2 pt-2 border-t">
                                        <Link href={`/offices/${office.id}/edit`} className="flex-1">
                                            <Button variant="outline" className="w-full">
                                                <Edit className="mr-2 h-4 w-4" />
                                                Edit
                                            </Button>
                                        </Link>
                                        <Button
                                            variant="outline"
                                            className="flex-1"
                                            onClick={() => handleDelete(office)}
                                        >
                                            <Trash2 className="mr-2 h-4 w-4" />
                                            Delete
                                        </Button>
                                    </div>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
