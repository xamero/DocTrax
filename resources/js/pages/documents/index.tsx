import { Head, Link, router } from '@inertiajs/react';
import { FileText, Plus, Search } from 'lucide-react';
import { useState, useEffect } from 'react';

import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import { Card } from '@/components/ui/card';
import { documentApi, type Document } from '@/lib/api';
import DocumentCreateModal from '@/components/document-create-modal';
import { dashboard } from '@/routes';
import documents from '@/routes/documents';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
    {
        title: 'Documents',
        href: documents.index().url,
    },
];

interface Props {
    documents: Document[];
    pagination: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
    search?: string;
    routes?: Route[];
}

const statusColors: Record<string, string> = {
    draft: 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200',
    registered: 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
    in_transit: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200',
    received: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
    under_review: 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200',
    approved: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200',
    returned: 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200',
    forwarded: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900 dark:text-indigo-200',
    completed: 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200',
    cancelled: 'bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-200',
};

const formatStatus = (status: string): string => {
    return status
        .split('_')
        .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');
};

interface Route {
    id: number;
    code: string;
    name: string;
    description?: string;
    procurement_type?: string;
    offices?: Array<{
        id: number;
        sequence: number;
        office: {
            id: number;
            name: string;
        };
    }>;
}

export default function DocumentsIndex({ documents, pagination, search: initialSearch = '', routes: initialRoutes = [] }: Props) {
    const [search, setSearch] = useState(initialSearch);
    const [isModalOpen, setIsModalOpen] = useState(false);

    // Sync search state with URL params on mount
    useEffect(() => {
        const urlSearch = new URLSearchParams(window.location.search).get('search') || '';
        if (urlSearch && urlSearch !== search) {
            setSearch(urlSearch);
        }
    }, []);

    const handleSearch = (e: React.FormEvent) => {
        e.preventDefault();
        router.get('/documents', search ? { search } : {}, { 
            preserveState: true,
            preserveScroll: true,
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Documents" />

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto px-6 py-8">
                {/* Header */}
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-3xl font-bold tracking-tight">Documents</h1>
                        <p className="text-muted-foreground">
                            Track and manage procurement documents
                        </p>
                    </div>
                    <Button onClick={() => setIsModalOpen(true)}>
                        <Plus className="mr-2 h-4 w-4" />
                        Register Document
                    </Button>
                </div>

                {/* Search */}
                <form onSubmit={handleSearch} className="flex gap-2">
                    <div className="relative flex-1">
                        <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            type="search"
                            placeholder="Search by title or tracking number..."
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            className="pl-10"
                        />
                    </div>
                    <Button type="submit">Search</Button>
                </form>

                {/* Documents List */}
                {documents.length === 0 ? (
                    <div className="text-center py-12">
                        <FileText className="mx-auto h-12 w-12 text-muted-foreground" />
                        <h3 className="mt-4 text-lg font-semibold">No documents found</h3>
                        <p className="mt-2 text-sm text-muted-foreground">
                            Get started by registering a new document.
                        </p>
                        <Button onClick={() => setIsModalOpen(true)} className="mt-4">
                            Register Document
                        </Button>
                    </div>
                ) : (
                    <div className="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                        {documents.map((document) => (
                            <Link
                                key={document.id}
                                href={`/documents/${document.id}`}
                                className="block"
                            >
                                <Card className="h-full transition-shadow hover:shadow-md hover:border-primary/50">
                                    <div className="p-6">
                                        <div className="flex items-start justify-between">
                                            <div className="flex-1">
                                                <div className="flex items-center gap-3">
                                                    <h3 className="text-lg font-semibold">
                                                        {document.title}
                                                    </h3>
                                                    <Badge
                                                        className={
                                                            statusColors[document.status] ||
                                                            'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200'
                                                        }
                                                    >
                                                        {formatStatus(document.status)}
                                                    </Badge>
                                                </div>
                                                <p className="mt-1 text-sm text-muted-foreground">
                                                    {document.tracking_number}
                                                </p>
                                                {document.current_office && (
                                                    <p className="mt-2 text-sm text-muted-foreground">
                                                        Current Office:{' '}
                                                        <span className="font-medium text-foreground">
                                                            {document.current_office.name}
                                                        </span>
                                                    </p>
                                                )}
                                                {document.route && (
                                                    <p className="mt-1 text-sm text-muted-foreground">
                                                        Route: <span className="font-medium">{document.route.name}</span>
                                                    </p>
                                                )}
                                            </div>
                                            <div className="text-right text-sm text-muted-foreground">
                                                <div className="font-semibold text-foreground">
                                                    ₱{Number(document.amount).toLocaleString('en-US', {
                                                        minimumFractionDigits: 2,
                                                        maximumFractionDigits: 2,
                                                    })}
                                                </div>
                                                {document.registered_at && (
                                                    <div className="mt-1">
                                                        {new Date(document.registered_at).toLocaleDateString('en-US', {
                                                            year: 'numeric',
                                                            month: 'short',
                                                            day: 'numeric',
                                                        })}
                                                    </div>
                                                )}
                                            </div>
                                        </div>
                                    </div>
                                </Card>
                            </Link>
                        ))}
                    </div>
                )}

                {/* Pagination */}
                {pagination.last_page > 1 && (
                    <div className="flex items-center justify-between">
                        <div className="text-sm text-muted-foreground">
                            Showing {((pagination.current_page - 1) * pagination.per_page) + 1} to{' '}
                            {Math.min(pagination.current_page * pagination.per_page, pagination.total)} of{' '}
                            {pagination.total} documents
                        </div>
                        <div className="flex gap-2">
                            {pagination.current_page > 1 && (
                                <Button
                                    variant="outline"
                                    onClick={() => router.get('/documents', { page: pagination.current_page - 1 })}
                                >
                                    Previous
                                </Button>
                            )}
                            {pagination.current_page < pagination.last_page && (
                                <Button
                                    variant="outline"
                                    onClick={() => router.get('/documents', { page: pagination.current_page + 1 })}
                                >
                                    Next
                                </Button>
                            )}
                        </div>
                    </div>
                )}

                {/* Document Create Modal */}
                <DocumentCreateModal
                    open={isModalOpen}
                    onOpenChange={setIsModalOpen}
                    routes={initialRoutes}
                />
            </div>
        </AppLayout>
    );
}
