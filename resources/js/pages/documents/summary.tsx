import { Head, Link, router } from '@inertiajs/react';
import { FileText, LayoutGrid, Building2 } from 'lucide-react';
import { useState } from 'react';

import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { dashboard } from '@/routes';
import documents from '@/routes/documents';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
    {
        title: 'Summary Report',
        href: '/documents/summary',
    },
];

interface Document {
    id: number;
    tracking_number: string;
    title: string;
    status: string;
    amount: number;
    procurement_type?: string;
    registered_at?: string;
    current_office?: {
        name: string;
        acronym?: string;
    };
    route?: {
        name: string;
    };
}

interface Column {
    id: string | number;
    title: string;
    acronym?: string;
    type: 'status' | 'office';
    documents: Document[];
}

interface Props {
    columns: Column[];
    viewMode: 'status' | 'office';
    totalDocuments: number;
}

const statusColors: Record<string, string> = {
    registered: 'bg-blue-100 text-blue-800',
    in_transit: 'bg-yellow-100 text-yellow-800',
    received: 'bg-green-100 text-green-800',
    under_review: 'bg-purple-100 text-purple-800',
    approved: 'bg-emerald-100 text-emerald-800',
    available_for_pickup: 'bg-orange-100 text-orange-800',
    returned: 'bg-red-100 text-red-800',
    completed: 'bg-gray-100 text-gray-800',
    cancelled: 'bg-slate-100 text-slate-800',
};

const formatStatus = (status: string): string => {
    return status
        .split('_')
        .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');
};

const formatAmount = (amount: number): string => {
    return `₱${Number(amount).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })}`;
};

export default function DocumentsSummary({ columns, viewMode, totalDocuments }: Props) {
    const [currentViewMode, setCurrentViewMode] = useState<'status' | 'office'>(viewMode);

    const handleViewModeChange = (mode: 'status' | 'office') => {
        setCurrentViewMode(mode);
        router.get('/documents/summary', { view: mode }, {
            preserveState: false,
            preserveScroll: false,
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Summary Report" />

            <div className="flex h-full flex-1 flex-col gap-6 overflow-hidden px-6 py-8">
                {/* Header */}
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Summary Report</h1>
                        <p className="text-muted-foreground">
                            View documents by {currentViewMode === 'status' ? 'status' : 'office'}
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        <Button
                            variant={currentViewMode === 'status' ? 'default' : 'outline'}
                            onClick={() => handleViewModeChange('status')}
                        >
                            <LayoutGrid className="mr-2 h-4 w-4" />
                            By Status
                        </Button>
                        <Button
                            variant={currentViewMode === 'office' ? 'default' : 'outline'}
                            onClick={() => handleViewModeChange('office')}
                        >
                            <Building2 className="mr-2 h-4 w-4" />
                            By Office
                        </Button>
                    </div>
                </div>

                {/* Kanban Board */}
                <div className="flex-1 overflow-x-auto overflow-y-hidden">
                    <div className="flex gap-4 h-full min-w-max pb-4">
                        {columns.map((column) => (
                            <div key={column.id} className="flex-shrink-0 w-80 flex flex-col">
                                {/* Column Header */}
                                <div className="bg-muted rounded-t-lg p-4 border-b">
                                    <div className="flex items-center justify-between mb-2">
                                        <h3 className="font-semibold text-lg">
                                            {column.title}
                                            {column.acronym && (
                                                <span className="text-sm text-muted-foreground ml-2">
                                                    ({column.acronym})
                                                </span>
                                            )}
                                        </h3>
                                        <Badge variant="outline" className="text-xs">
                                            {column.documents.length}
                                        </Badge>
                                    </div>
                                </div>

                                {/* Column Content - Scrollable */}
                                <div className="flex-1 bg-muted/30 rounded-b-lg p-4 overflow-y-auto min-h-0">
                                    <div className="space-y-3">
                                        {column.documents.length === 0 ? (
                                            <div className="text-center py-8 text-muted-foreground text-sm">
                                                No documents
                                            </div>
                                        ) : (
                                            column.documents.map((document) => (
                                                <Link
                                                    key={document.id}
                                                    href={documents.show({ document: document.id }).url}
                                                    className="block"
                                                >
                                                    <Card className="cursor-pointer transition-shadow hover:shadow-md hover:border-primary/50 h-full">
                                                        <CardContent className="p-4 space-y-3">
                                                            <div className="flex items-start justify-between">
                                                                <div className="flex-1">
                                                                    <h4 className="font-semibold text-sm line-clamp-2 mb-1">
                                                                        {document.title}
                                                                    </h4>
                                                                    <p className="text-xs text-muted-foreground font-mono">
                                                                        {document.tracking_number}
                                                                    </p>
                                                                </div>
                                                                {currentViewMode === 'status' && (
                                                                    <Badge
                                                                        className={statusColors[document.status] || 'bg-gray-100 text-gray-800'}
                                                                        variant="outline"
                                                                        style={{ fontSize: '10px' }}
                                                                    >
                                                                        {formatStatus(document.status)}
                                                                    </Badge>
                                                                )}
                                                            </div>

                                                            <div className="space-y-1 text-xs">
                                                                <div className="flex items-center justify-between">
                                                                    <span className="text-muted-foreground">Amount:</span>
                                                                    <span className="font-semibold">
                                                                        {formatAmount(document.amount)}
                                                                    </span>
                                                                </div>
                                                                {currentViewMode === 'status' && document.current_office && (
                                                                    <div className="flex items-center justify-between">
                                                                        <span className="text-muted-foreground">Office:</span>
                                                                        <span>
                                                                            {document.current_office.acronym
                                                                                ? `${document.current_office.acronym} - ${document.current_office.name}`
                                                                                : document.current_office.name}
                                                                        </span>
                                                                    </div>
                                                                )}
                                                                {document.route && (
                                                                    <div className="flex items-center justify-between">
                                                                        <span className="text-muted-foreground">Route:</span>
                                                                        <span className="truncate ml-2">{document.route.name}</span>
                                                                    </div>
                                                                )}
                                                                {document.registered_at && (
                                                                    <div className="flex items-center justify-between">
                                                                        <span className="text-muted-foreground">Registered:</span>
                                                                        <span>
                                                                            {new Date(document.registered_at).toLocaleDateString('en-US', {
                                                                                month: 'short',
                                                                                day: 'numeric',
                                                                                year: 'numeric',
                                                                            })}
                                                                        </span>
                                                                    </div>
                                                                )}
                                                            </div>
                                                        </CardContent>
                                                    </Card>
                                                </Link>
                                            ))
                                        )}
                                    </div>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>

                {/* Footer Stats */}
                <div className="text-sm text-muted-foreground text-center pt-4 border-t">
                    Total Documents: <strong className="text-foreground">{totalDocuments}</strong>
                </div>
            </div>
        </AppLayout>
    );
}
