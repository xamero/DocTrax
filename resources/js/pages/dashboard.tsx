import { Head, Link, router } from '@inertiajs/react';
import { CheckCircle2, Clock, FileText, Package, RotateCcw, TrendingUp } from 'lucide-react';
import { useState, useEffect } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import DocumentCreateModal from '@/components/document-create-modal';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
];

interface Document {
    id: number;
    tracking_number: string;
    title: string;
    status: string;
    current_office?: {
        name: string;
        acronym: string;
    };
    route?: {
        name: string;
    };
}

interface DashboardProps {
    stats: {
        total_documents: number;
        pending: number;
        in_transit: number;
        completed: number;
        returned: number;
    };
    recentDocuments: Document[];
    documentsAtOffice?: number;
    userOffice?: {
        name: string;
        acronym: string;
    } | null;
    routes?: Route[];
}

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

export default function Dashboard({
    stats,
    recentDocuments,
    documentsAtOffice = 0,
    userOffice,
    routes: initialRoutes = [],
}: DashboardProps) {
    const [isModalOpen, setIsModalOpen] = useState(false);
    const statCards = [
        {
            title: 'Total Documents',
            value: stats.total_documents,
            icon: FileText,
            description: 'All documents in system',
            color: 'text-blue-600 dark:text-blue-400',
        },
        {
            title: 'Pending',
            value: stats.pending,
            icon: Clock,
            description: 'Awaiting processing',
            color: 'text-yellow-600 dark:text-yellow-400',
        },
        {
            title: 'In Transit',
            value: stats.in_transit,
            icon: Package,
            description: 'Currently being routed',
            color: 'text-purple-600 dark:text-purple-400',
        },
        {
            title: 'Completed',
            value: stats.completed,
            icon: CheckCircle2,
            description: 'Successfully processed',
            color: 'text-green-600 dark:text-green-400',
        },
        {
            title: 'Returned',
            value: stats.returned,
            icon: RotateCcw,
            description: 'Returned for revision',
            color: 'text-red-600 dark:text-red-400',
        },
    ];

    if (userOffice) {
        statCards.splice(1, 0, {
            title: 'At My Office',
            value: documentsAtOffice,
            icon: TrendingUp,
            description: `Documents at ${userOffice.acronym}`,
            color: 'text-indigo-600 dark:text-indigo-400',
        });
    }

    const getStatusBadge = (status: string) => {
        const statusStyles: Record<string, string> = {
            draft: 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200',
            registered: 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
            pending: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
            in_transit: 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400',
            received: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
            under_review: 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400',
            approved: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200',
            returned: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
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

        return (
            <span
                className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${
                    statusStyles[status] || 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200'
                }`}
            >
                {formatStatus(status)}
            </span>
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Dashboard" />
            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto px-6 py-8">
                {/* Header */}
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-3xl font-bold tracking-tight">Dashboard</h1>
                        <p className="text-muted-foreground">
                            {userOffice
                                ? `Welcome to ${userOffice.name} (${userOffice.acronym})`
                                : 'BAC Document Tracking System Overview'}
                        </p>
                    </div>
                    <Button onClick={() => setIsModalOpen(true)}>Register Document</Button>
                </div>

                {/* Statistics Cards */}
                <div className="grid gap-6 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                    {statCards.map((stat) => {
                        const Icon = stat.icon;
                        return (
                            <Card key={stat.title} className="transition-shadow hover:shadow-md">
                                <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                                    <CardTitle className="text-sm font-medium">
                                        {stat.title}
                                    </CardTitle>
                                    <Icon className={`h-4 w-4 ${stat.color}`} />
                                </CardHeader>
                                <CardContent>
                                    <div className="text-2xl font-bold">{stat.value}</div>
                                    <p className="text-xs text-muted-foreground mt-1">
                                        {stat.description}
                                    </p>
                                </CardContent>
                            </Card>
                        );
                    })}
                </div>

                {/* Recent Documents */}
                <Card>
                    <CardHeader>
                        <div className="flex items-center justify-between">
                            <div>
                                <CardTitle>Recent Documents</CardTitle>
                                <CardDescription>
                                    Latest documents registered in the system
                                </CardDescription>
                            </div>
                            <Link href="/documents">
                                <Button variant="outline">View All</Button>
                            </Link>
                        </div>
                    </CardHeader>
                    <CardContent>
                        {recentDocuments.length > 0 ? (
                            <div className="space-y-4">
                                {recentDocuments.map((document) => (
                                    <Link
                                        key={document.id}
                                        href={`/documents/${document.id}`}
                                        className="block rounded-lg border p-4 transition-colors hover:bg-accent"
                                    >
                                        <div className="flex items-start justify-between">
                                            <div className="space-y-1">
                                                <div className="flex items-center gap-2">
                                                    <p className="font-semibold">
                                                        {document.tracking_number}
                                                    </p>
                                                    {getStatusBadge(document.status)}
                                                </div>
                                                <p className="text-sm text-muted-foreground">
                                                    {document.title}
                                                </p>
                                                <div className="flex items-center gap-4 text-xs text-muted-foreground">
                                                    {document.route && (
                                                        <span>Route: {document.route.name}</span>
                                                    )}
                                                    {document.current_office && (
                                                        <span>
                                                            Office: {document.current_office.acronym}
                                                        </span>
                                                    )}
                                                </div>
                                            </div>
                                        </div>
                                    </Link>
                                ))}
                            </div>
                        ) : (
                            <div className="text-center py-8 text-muted-foreground">
                                <FileText className="mx-auto h-12 w-12 mb-4 opacity-50" />
                                <p>No documents yet</p>
                                <Button
                                    variant="link"
                                    className="mt-2"
                                    onClick={() => setIsModalOpen(true)}
                                >
                                    Register your first document
                                </Button>
                            </div>
                        )}
                    </CardContent>
                </Card>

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
