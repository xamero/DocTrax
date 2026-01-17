import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Plus, Trash2, ChevronUp, ChevronDown } from 'lucide-react';
import { useState, FormEvent, useEffect } from 'react';

import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/card';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Checkbox } from '@/components/ui/checkbox';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';

interface Office {
    id: number;
    code: string;
    name: string;
    acronym?: string;
}

interface RouteOffice {
    office_id: number;
    sequence: number;
    is_required?: boolean;
    estimated_days?: number;
}

interface Route {
    id: number;
    code: string;
    name: string;
    description?: string;
    procurement_type?: string;
    min_amount?: number;
    max_amount?: number;
    is_active: boolean;
    route_offices?: Array<{
        id: number;
        sequence: number;
        is_required?: boolean;
        estimated_days?: number;
        office: {
            id: number;
            name: string;
            acronym?: string;
        };
    }>;
}

interface Props {
    route: Route;
    offices: Office[];
}

const procurementTypes = [
    { value: 'shopping', label: 'Shopping' },
    { value: 'small_value', label: 'Small Value Procurement' },
    { value: 'competitive_bidding', label: 'Competitive Bidding' },
    { value: 'negotiated', label: 'Negotiated Procurement' },
    { value: 'repeat_order', label: 'Repeat Order' },
    { value: 'emergency', label: 'Emergency Procurement' },
];

export default function RouteEdit({ route, offices }: Props) {
    const [routeOffices, setRouteOffices] = useState<RouteOffice[]>([]);

    const form = useForm({
        code: route.code,
        name: route.name,
        description: route.description || '',
        procurement_type: route.procurement_type || '',
        min_amount: route.min_amount?.toString() || '',
        max_amount: route.max_amount?.toString() || '',
        is_active: route.is_active,
        offices: [] as RouteOffice[],
    });

    // Initialize route offices from route data
    useEffect(() => {
        if (route.route_offices && route.route_offices.length > 0) {
            const initialOffices: RouteOffice[] = route.route_offices.map((ro) => ({
                office_id: ro.office.id,
                sequence: ro.sequence,
                is_required: ro.is_required ?? true,
                estimated_days: ro.estimated_days,
            }));
            setRouteOffices(initialOffices);
        }
    }, [route]);

    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: 'Dashboard',
            href: dashboard().url,
        },
        {
            title: 'Routes',
            href: '/routes',
        },
        {
            title: 'Edit Route',
            href: `/routes/${route.id}/edit`,
        },
    ];

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();

        // Validate that at least one office is added
        if (routeOffices.length === 0) {
            alert('Please add at least one office to the route.');
            return;
        }

        // Ensure sequences are unique and sequential
        const sortedOffices = [...routeOffices]
            .sort((a, b) => a.sequence - b.sequence)
            .map((office, index) => ({
                ...office,
                sequence: index + 1,
            }));

        form.setData('offices', sortedOffices);

        form.put(`/routes/${route.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                router.visit('/routes');
            },
        });
    };

    const addOffice = () => {
        const nextSequence = routeOffices.length > 0 
            ? Math.max(...routeOffices.map(o => o.sequence)) + 1 
            : 1;
        
        setRouteOffices([
            ...routeOffices,
            {
                office_id: 0,
                sequence: nextSequence,
                is_required: true,
                estimated_days: undefined,
            },
        ]);
    };

    const removeOffice = (index: number) => {
        const newOffices = routeOffices.filter((_, i) => i !== index);
        // Re-sequence remaining offices
        const resequenced = newOffices
            .sort((a, b) => a.sequence - b.sequence)
            .map((office, idx) => ({
                ...office,
                sequence: idx + 1,
            }));
        setRouteOffices(resequenced);
    };

    const updateOffice = (index: number, updates: Partial<RouteOffice>) => {
        const newOffices = [...routeOffices];
        newOffices[index] = { ...newOffices[index], ...updates };
        setRouteOffices(newOffices);
    };

    const moveOffice = (index: number, direction: 'up' | 'down') => {
        const newOffices = [...routeOffices];
        const targetIndex = direction === 'up' ? index - 1 : index + 1;

        if (targetIndex < 0 || targetIndex >= newOffices.length) {
            return;
        }

        // Swap sequences
        const tempSequence = newOffices[index].sequence;
        newOffices[index].sequence = newOffices[targetIndex].sequence;
        newOffices[targetIndex].sequence = tempSequence;

        // Re-sequence all
        const sorted = newOffices.sort((a, b) => a.sequence - b.sequence);
        const resequenced = sorted.map((office, idx) => ({
            ...office,
            sequence: idx + 1,
        }));

        setRouteOffices(resequenced);
    };

    const getAvailableOffices = (currentOfficeId: number) => {
        const usedOfficeIds = routeOffices
            .filter((o, idx) => o.office_id && o.office_id !== currentOfficeId)
            .map(o => o.office_id);
        return offices.filter(o => !usedOfficeIds.includes(o.id));
    };

    const getOfficeName = (officeId: number) => {
        const office = offices.find(o => o.id === officeId);
        return office ? (office.acronym ? `${office.acronym} - ${office.name}` : office.name) : '';
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Edit Route" />

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto px-6 py-8">
                {/* Header */}
                <div className="flex items-center justify-between">
                    <div className="flex items-center gap-4">
                        <Link href="/routes">
                            <Button variant="ghost" size="icon">
                                <ArrowLeft className="h-4 w-4" />
                            </Button>
                        </Link>
                        <div>
                            <h1 className="text-2xl font-bold tracking-tight">Edit Route</h1>
                            <p className="text-muted-foreground">Update document routing path configuration</p>
                        </div>
                    </div>
                </div>

                {/* Form */}
                <form onSubmit={handleSubmit} className="space-y-6">
                    {/* Route Information */}
                    <Card>
                        <CardHeader>
                            <CardTitle>Route Information</CardTitle>
                            <CardDescription>Basic information about the route</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="grid gap-4 md:grid-cols-2">
                                <div>
                                    <Label htmlFor="code">
                                        Route Code <span className="text-destructive">*</span>
                                    </Label>
                                    <Input
                                        id="code"
                                        value={form.data.code}
                                        onChange={(e) => form.setData('code', e.target.value)}
                                        placeholder="e.g., STD-PROC-001"
                                        required
                                        maxLength={50}
                                        className={form.errors.code ? 'border-destructive' : ''}
                                    />
                                    {form.errors.code && (
                                        <p className="text-sm text-destructive mt-1">{form.errors.code}</p>
                                    )}
                                </div>

                                <div>
                                    <Label htmlFor="name">
                                        Route Name <span className="text-destructive">*</span>
                                    </Label>
                                    <Input
                                        id="name"
                                        value={form.data.name}
                                        onChange={(e) => form.setData('name', e.target.value)}
                                        placeholder="e.g., Standard Procurement Route"
                                        required
                                        maxLength={255}
                                        className={form.errors.name ? 'border-destructive' : ''}
                                    />
                                    {form.errors.name && (
                                        <p className="text-sm text-destructive mt-1">{form.errors.name}</p>
                                    )}
                                </div>
                            </div>

                            <div>
                                <Label htmlFor="description">Description</Label>
                                <Textarea
                                    id="description"
                                    value={form.data.description || ''}
                                    onChange={(e) => form.setData('description', e.target.value)}
                                    placeholder="Optional description of this route"
                                    rows={3}
                                    className={form.errors.description ? 'border-destructive' : ''}
                                />
                                {form.errors.description && (
                                    <p className="text-sm text-destructive mt-1">{form.errors.description}</p>
                                )}
                            </div>

                            <div className="grid gap-4 md:grid-cols-2">
                                <div>
                                    <Label htmlFor="procurement_type">Procurement Type</Label>
                                    <Select
                                        value={form.data.procurement_type}
                                        onValueChange={(value) => form.setData('procurement_type', value)}
                                    >
                                        <SelectTrigger id="procurement_type" className={form.errors.procurement_type ? 'border-destructive' : ''}>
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
                            </div>

                            <div className="grid gap-4 md:grid-cols-2">
                                <div>
                                    <Label htmlFor="min_amount">Minimum Amount (₱)</Label>
                                    <Input
                                        id="min_amount"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        value={form.data.min_amount || ''}
                                        onChange={(e) => form.setData('min_amount', e.target.value)}
                                        placeholder="0.00"
                                        className={form.errors.min_amount ? 'border-destructive' : ''}
                                    />
                                    {form.errors.min_amount && (
                                        <p className="text-sm text-destructive mt-1">{form.errors.min_amount}</p>
                                    )}
                                </div>

                                <div>
                                    <Label htmlFor="max_amount">Maximum Amount (₱)</Label>
                                    <Input
                                        id="max_amount"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        value={form.data.max_amount || ''}
                                        onChange={(e) => form.setData('max_amount', e.target.value)}
                                        placeholder="Leave empty for no limit"
                                        className={form.errors.max_amount ? 'border-destructive' : ''}
                                    />
                                    {form.errors.max_amount && (
                                        <p className="text-sm text-destructive mt-1">{form.errors.max_amount}</p>
                                    )}
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    {/* Route Offices */}
                    <Card>
                        <CardHeader>
                            <div className="flex items-center justify-between">
                                <div>
                                    <CardTitle>Office Sequence</CardTitle>
                                    <CardDescription>Define the order of offices for document routing</CardDescription>
                                </div>
                                <Button type="button" onClick={addOffice} variant="outline">
                                    <Plus className="mr-2 h-4 w-4" />
                                    Add Office
                                </Button>
                            </div>
                        </CardHeader>
                        <CardContent>
                            {routeOffices.length === 0 ? (
                                <div className="text-center py-8 text-muted-foreground">
                                    <p>No offices added yet. Click "Add Office" to start.</p>
                                </div>
                            ) : (
                                <div className="space-y-4">
                                    {routeOffices
                                        .sort((a, b) => a.sequence - b.sequence)
                                        .map((routeOffice, index) => {
                                            const sortedIndex = routeOffices
                                                .sort((a, b) => a.sequence - b.sequence)
                                                .findIndex(o => o.sequence === routeOffice.sequence);
                                            const availableOffices = getAvailableOffices(routeOffice.office_id);
                                            const isFirst = sortedIndex === 0;
                                            const isLast = sortedIndex === routeOffices.length - 1;

                                            return (
                                                <div key={index} className="flex gap-4 items-start p-4 border rounded-lg">
                                                    <div className="flex flex-col items-center gap-2 pt-2">
                                                        <span className="text-sm font-semibold text-muted-foreground min-w-[2rem] text-center">
                                                            {routeOffice.sequence}
                                                        </span>
                                                        <div className="flex flex-col gap-1">
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="icon"
                                                                className="h-6 w-6"
                                                                onClick={() => moveOffice(sortedIndex, 'up')}
                                                                disabled={isFirst}
                                                            >
                                                                <ChevronUp className="h-3 w-3" />
                                                            </Button>
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="icon"
                                                                className="h-6 w-6"
                                                                onClick={() => moveOffice(sortedIndex, 'down')}
                                                                disabled={isLast}
                                                            >
                                                                <ChevronDown className="h-3 w-3" />
                                                            </Button>
                                                        </div>
                                                    </div>

                                                    <div className="flex-1 grid gap-4 md:grid-cols-2">
                                                        <div>
                                                            <Label>Office</Label>
                                                            <Select
                                                                value={routeOffice.office_id?.toString() || ''}
                                                                onValueChange={(value) => updateOffice(sortedIndex, { office_id: parseInt(value) })}
                                                                required
                                                            >
                                                                <SelectTrigger>
                                                                    <SelectValue placeholder="Select office" />
                                                                </SelectTrigger>
                                                                <SelectContent>
                                                                    {routeOffice.office_id ? (
                                                                        <SelectItem value={routeOffice.office_id.toString()}>
                                                                            {getOfficeName(routeOffice.office_id)}
                                                                        </SelectItem>
                                                                    ) : null}
                                                                    {availableOffices.map((office) => (
                                                                        <SelectItem key={office.id} value={office.id.toString()}>
                                                                            {office.acronym ? `${office.acronym} - ${office.name}` : office.name}
                                                                        </SelectItem>
                                                                    ))}
                                                                </SelectContent>
                                                            </Select>
                                                        </div>

                                                        <div>
                                                            <Label>Estimated Days</Label>
                                                            <Input
                                                                type="number"
                                                                min="1"
                                                                value={routeOffice.estimated_days || ''}
                                                                onChange={(e) => updateOffice(sortedIndex, { 
                                                                    estimated_days: e.target.value ? parseInt(e.target.value) : undefined 
                                                                })}
                                                                placeholder="Optional"
                                                            />
                                                        </div>
                                                    </div>

                                                    <div className="flex flex-col gap-2 pt-8">
                                                        <div className="flex items-center space-x-2">
                                                            <Checkbox
                                                                id={`required-${index}`}
                                                                checked={routeOffice.is_required ?? true}
                                                                onCheckedChange={(checked) => updateOffice(sortedIndex, { is_required: checked as boolean })}
                                                            />
                                                            <Label htmlFor={`required-${index}`} className="text-sm font-normal cursor-pointer">
                                                                Required
                                                            </Label>
                                                        </div>
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon"
                                                            onClick={() => removeOffice(sortedIndex)}
                                                            className="text-destructive hover:text-destructive"
                                                        >
                                                            <Trash2 className="h-4 w-4" />
                                                        </Button>
                                                    </div>
                                                </div>
                                            );
                                        })}
                                </div>
                            )}
                            {form.errors.offices && (
                                <p className="text-sm text-destructive mt-2">{form.errors.offices}</p>
                            )}
                        </CardContent>
                    </Card>

                    {/* Form Actions */}
                    <div className="flex justify-end gap-2">
                        <Link href="/routes">
                            <Button type="button" variant="outline">
                                Cancel
                            </Button>
                        </Link>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? 'Updating...' : 'Update Route'}
                        </Button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
