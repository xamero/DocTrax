import { Head, Link, router } from '@inertiajs/react';
import { Plus, Route as RouteIcon, Edit, Trash2 } from 'lucide-react';
import { useState } from 'react';

import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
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
        title: 'Routes',
        href: '/routes',
    },
];

interface Route {
    id: number;
    code: string;
    name: string;
    description?: string;
    procurement_type?: string;
    min_amount?: number;
    max_amount?: number;
    is_active: boolean;
    version: number;
    route_offices?: Array<{
        id: number;
        sequence: number;
        office: {
            id: number;
            name: string;
            acronym?: string;
        };
    }>;
    creator?: {
        id: number;
        name: string;
    };
}

interface Props {
    routes: Route[];
    filters?: {
        is_active?: boolean;
        procurement_type?: string;
    };
}

const procurementTypeLabels: Record<string, string> = {
    shopping: 'Shopping',
    small_value: 'Small Value',
    competitive_bidding: 'Competitive Bidding',
    negotiated: 'Negotiated',
    repeat_order: 'Repeat Order',
    emergency: 'Emergency',
};

export default function RoutesIndex({ routes, filters = {} }: Props) {
    const handleDelete = (route: Route) => {
        if (confirm(`Are you sure you want to deactivate route "${route.name}"?`)) {
            router.delete(`/routes/${route.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    // Show success message (you can add toast notification here)
                },
            });
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Routes" />

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto px-6 py-8">
                {/* Header */}
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Routes</h1>
                        <p className="text-muted-foreground">Manage document routing configurations</p>
                    </div>
                    <Link href="/routes/create">
                        <Button>
                            <Plus className="mr-2 h-4 w-4" />
                            Create Route
                        </Button>
                    </Link>
                </div>

                {/* Routes List */}
                {routes.length === 0 ? (
                    <Card>
                        <CardContent className="flex flex-col items-center justify-center py-12">
                            <RouteIcon className="h-12 w-12 text-muted-foreground mb-4" />
                            <h3 className="text-lg font-semibold mb-2">No routes found</h3>
                            <p className="text-muted-foreground text-center mb-4">
                                Get started by creating your first route configuration.
                            </p>
                            <Link href="/routes/create">
                                <Button>
                                    <Plus className="mr-2 h-4 w-4" />
                                    Create Route
                                </Button>
                            </Link>
                        </CardContent>
                    </Card>
                ) : (
                    <div className="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                        {routes.map((route) => (
                            <Card key={route.id} className="h-full transition-shadow hover:shadow-md hover:border-primary/50">
                                <CardHeader>
                                    <div className="flex items-start justify-between">
                                        <div className="flex-1">
                                            <CardTitle className="flex items-center gap-2">
                                                {route.name}
                                                {!route.is_active && (
                                                    <Badge variant="outline" className="text-xs">
                                                        Inactive
                                                    </Badge>
                                                )}
                                            </CardTitle>
                                            <CardDescription className="mt-1">{route.code}</CardDescription>
                                        </div>
                                    </div>
                                </CardHeader>
                                <CardContent className="flex flex-col gap-4">
                                    {route.description && (
                                        <p className="text-sm text-muted-foreground">{route.description}</p>
                                    )}

                                    <div className="space-y-2">
                                        {route.procurement_type && (
                                            <div className="flex items-center gap-2">
                                                <span className="text-sm font-medium">Type:</span>
                                                <Badge variant="outline">
                                                    {procurementTypeLabels[route.procurement_type] || route.procurement_type}
                                                </Badge>
                                            </div>
                                        )}

                                        {(route.min_amount || route.max_amount) && (
                                            <div className="flex items-center gap-2">
                                                <span className="text-sm font-medium">Amount Range:</span>
                                                <span className="text-sm text-muted-foreground">
                                                    {route.min_amount
                                                        ? `₱${Number(route.min_amount).toLocaleString('en-US', {
                                                              minimumFractionDigits: 2,
                                                              maximumFractionDigits: 2,
                                                          })}`
                                                        : '₱0.00'}
                                                    {' - '}
                                                    {route.max_amount
                                                        ? `₱${Number(route.max_amount).toLocaleString('en-US', {
                                                              minimumFractionDigits: 2,
                                                              maximumFractionDigits: 2,
                                                          })}`
                                                        : 'No limit'}
                                                </span>
                                            </div>
                                        )}

                                        <div className="flex items-center gap-2">
                                            <span className="text-sm font-medium">Offices:</span>
                                            <span className="text-sm text-muted-foreground">
                                                {route.route_offices?.length || 0} office(s)
                                            </span>
                                        </div>

                                        {route.route_offices && route.route_offices.length > 0 && (
                                            <div className="pt-2 border-t">
                                                <p className="text-sm font-medium mb-2">Office Sequence:</p>
                                                <div className="space-y-1">
                                                    {route.route_offices
                                                        .sort((a, b) => a.sequence - b.sequence)
                                                        .map((routeOffice) => (
                                                            <div key={routeOffice.id} className="flex items-center gap-2 text-sm">
                                                                <span className="text-muted-foreground w-6">
                                                                    {routeOffice.sequence}.
                                                                </span>
                                                                <span>
                                                                    {routeOffice.office.acronym
                                                                        ? `${routeOffice.office.acronym} - ${routeOffice.office.name}`
                                                                        : routeOffice.office.name}
                                                                </span>
                                                            </div>
                                                        ))}
                                                </div>
                                            </div>
                                        )}
                                    </div>

                                    <div className="flex gap-2 pt-2 border-t">
                                        <Link href={`/routes/${route.id}/edit`} className="flex-1">
                                            <Button variant="outline" className="w-full">
                                                <Edit className="mr-2 h-4 w-4" />
                                                Edit
                                            </Button>
                                        </Link>
                                        <Button
                                            variant="outline"
                                            className="flex-1"
                                            onClick={() => handleDelete(route)}
                                        >
                                            <Trash2 className="mr-2 h-4 w-4" />
                                            Deactivate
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
