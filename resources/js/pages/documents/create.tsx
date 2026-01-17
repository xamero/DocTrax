import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Upload, FileText } from 'lucide-react';
import { FormEvent, useState } from 'react';

import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Alert, AlertDescription } from '@/components/ui/alert';

interface Route {
    id: number;
    code: string;
    name: string;
    description?: string;
    procurement_type?: string;
    min_amount?: number;
    max_amount?: number;
    offices?: Array<{
        id: number;
        sequence: number;
        office: {
            id: number;
            name: string;
        };
    }>;
}

interface Props {
    routes: Route[];
}

const procurementTypes = [
    { value: 'shopping', label: 'Shopping' },
    { value: 'small_value', label: 'Small Value Procurement' },
    { value: 'competitive_bidding', label: 'Competitive Bidding' },
    { value: 'negotiated', label: 'Negotiated Procurement' },
    { value: 'repeat_order', label: 'Repeat Order' },
    { value: 'emergency', label: 'Emergency Procurement' },
];

export default function DocumentCreate({ routes }: Props) {
    const form = useForm({
        title: '',
        description: '',
        procurement_type: '',
        amount: '',
        route_id: '',
        origin_office_id: '',
    });

    const [selectedRoute, setSelectedRoute] = useState<Route | null>(null);

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();

        form.post('/documents', {
            preserveScroll: true,
            onSuccess: (page) => {
                // Redirect to document detail if ID is in response
                const documentId = page.props.document?.id || page.props.flash?.document_id;
                if (documentId) {
                    router.visit(`/documents/${documentId}`);
                } else {
                    router.visit('/documents');
                }
            },
        });
    };

    const handleRouteChange = (routeId: string) => {
        form.setData('route_id', routeId);
        const route = routes.find(r => r.id === parseInt(routeId));
        setSelectedRoute(route || null);
    };

    return (
        <AppLayout>
            <Head title="Register Document" />

            <div className="space-y-6">
                {/* Header */}
                <div className="flex items-center justify-between">
                    <div className="flex items-center gap-4">
                        <Button variant="ghost" size="icon" asChild>
                            <Link href="/documents">
                                <ArrowLeft className="h-4 w-4" />
                            </Link>
                        </Button>
                        <div>
                            <h1 className="text-3xl font-bold tracking-tight">Register Document</h1>
                            <p className="text-muted-foreground mt-1">
                                Register a new procurement document for tracking
                            </p>
                        </div>
                    </div>
                </div>

                {/* Form */}
                <form onSubmit={handleSubmit} className="space-y-6">
                    <div className="grid gap-6 md:grid-cols-2">
                        {/* Document Information */}
                        <Card>
                            <CardHeader>
                                <CardTitle>Document Information</CardTitle>
                                <CardDescription>Basic information about the procurement document</CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div>
                                    <Label htmlFor="title">
                                        Document Title <span className="text-destructive">*</span>
                                    </Label>
                                    <Input
                                        id="title"
                                        value={form.data.title}
                                        onChange={(e) => form.setData('title', e.target.value)}
                                        placeholder="e.g., Procurement of Office Equipment"
                                        required
                                        maxLength={500}
                                        className={form.errors.title ? 'border-destructive' : ''}
                                    />
                                    {form.errors.title && (
                                        <p className="text-sm text-destructive mt-1">{form.errors.title}</p>
                                    )}
                                </div>

                                <div>
                                    <Label htmlFor="description">Description</Label>
                                    <Textarea
                                        id="description"
                                        value={form.data.description}
                                        onChange={(e) => form.setData('description', e.target.value)}
                                        placeholder="Additional details about this procurement..."
                                        rows={4}
                                    />
                                    {form.errors.description && (
                                        <p className="text-sm text-destructive mt-1">{form.errors.description}</p>
                                    )}
                                </div>

                                <div>
                                    <Label htmlFor="procurement_type">
                                        Procurement Type <span className="text-destructive">*</span>
                                    </Label>
                                    <Select
                                        value={form.data.procurement_type}
                                        onValueChange={(value) => form.setData('procurement_type', value)}
                                        required
                                    >
                                        <SelectTrigger className={form.errors.procurement_type ? 'border-destructive' : ''}>
                                            <SelectValue placeholder="Select procurement type" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {procurementTypes.map((type) => (
                                                <SelectItem key={type.value} value={type.value}>
                                                    {type.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    {form.errors.procurement_type && (
                                        <p className="text-sm text-destructive mt-1">{form.errors.procurement_type}</p>
                                    )}
                                </div>

                                <div>
                                    <Label htmlFor="amount">
                                        Amount (PHP) <span className="text-destructive">*</span>
                                    </Label>
                                    <Input
                                        id="amount"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        value={form.data.amount}
                                        onChange={(e) => form.setData('amount', e.target.value)}
                                        placeholder="0.00"
                                        required
                                        className={form.errors.amount ? 'border-destructive' : ''}
                                    />
                                    {form.errors.amount && (
                                        <p className="text-sm text-destructive mt-1">{form.errors.amount}</p>
                                    )}
                                </div>
                            </CardContent>
                        </Card>

                        {/* Route Selection */}
                        <Card>
                            <CardHeader>
                                <CardTitle>Routing Information</CardTitle>
                                <CardDescription>Select the route this document will follow</CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div>
                                    <Label htmlFor="route_id">
                                        Route <span className="text-destructive">*</span>
                                    </Label>
                                    <Select
                                        value={form.data.route_id}
                                        onValueChange={handleRouteChange}
                                        required
                                    >
                                        <SelectTrigger className={form.errors.route_id ? 'border-destructive' : ''}>
                                            <SelectValue placeholder="Select a route" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {routes.map((route) => (
                                                <SelectItem key={route.id} value={route.id.toString()}>
                                                    <div className="flex flex-col">
                                                        <span>{route.name}</span>
                                                        {route.procurement_type && (
                                                            <span className="text-xs text-muted-foreground">
                                                                {procurementTypes.find(t => t.value === route.procurement_type)?.label}
                                                            </span>
                                                        )}
                                                    </div>
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    {form.errors.route_id && (
                                        <p className="text-sm text-destructive mt-1">{form.errors.route_id}</p>
                                    )}
                                    {selectedRoute?.description && (
                                        <p className="text-sm text-muted-foreground mt-2">
                                            {selectedRoute.description}
                                        </p>
                                    )}
                                </div>

                                {/* Route Preview */}
                                {selectedRoute && selectedRoute.offices && selectedRoute.offices.length > 0 && (
                                    <div className="mt-4 p-4 bg-muted rounded-lg">
                                        <Label className="text-sm font-semibold mb-2 block">Route Sequence</Label>
                                        <div className="space-y-2">
                                            {selectedRoute.offices
                                                .sort((a, b) => a.sequence - b.sequence)
                                                .map((routeOffice, index) => (
                                                    <div key={routeOffice.id} className="flex items-center gap-2 text-sm">
                                                        <div className="flex h-6 w-6 items-center justify-center rounded-full bg-primary text-primary-foreground text-xs font-semibold">
                                                            {routeOffice.sequence}
                                                        </div>
                                                        <span>{routeOffice.office.name}</span>
                                                        {index < selectedRoute.offices!.length - 1 && (
                                                            <ArrowLeft className="h-4 w-4 text-muted-foreground ml-auto rotate-90" />
                                                        )}
                                                    </div>
                                                ))}
                                        </div>
                                    </div>
                                )}

                                {selectedRoute && (
                                    <div className="mt-4 p-4 bg-blue-50 dark:bg-blue-950 rounded-lg">
                                        <p className="text-sm text-blue-900 dark:text-blue-100">
                                            <strong>Note:</strong> After registration, the document will be automatically
                                            assigned to the first office in the selected route and a tracking number will
                                            be generated.
                                        </p>
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    </div>

                    {/* Error Messages */}
                    {form.hasErrors && (
                        <Alert variant="destructive">
                            <AlertDescription>
                                Please fix the errors above before submitting.
                            </AlertDescription>
                        </Alert>
                    )}

                    {/* Form Actions */}
                    <div className="flex justify-end gap-4">
                        <Button type="button" variant="outline" asChild>
                            <Link href="/documents">Cancel</Link>
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? (
                                <>
                                    <Upload className="mr-2 h-4 w-4 animate-spin" />
                                    Registering...
                                </>
                            ) : (
                                <>
                                    <FileText className="mr-2 h-4 w-4" />
                                    Register Document
                                </>
                            )}
                        </Button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
