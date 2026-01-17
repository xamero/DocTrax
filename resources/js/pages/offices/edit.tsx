import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { FormEvent } from 'react';

import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';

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
    office: Office;
}

const breadcrumbs = (officeId: number): BreadcrumbItem[] => [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
    {
        title: 'Offices',
        href: '/offices',
    },
    {
        title: 'Edit Office',
        href: `/offices/${officeId}/edit`,
    },
];

export default function OfficeEdit({ office }: Props) {
    const form = useForm({
        code: office.code,
        name: office.name,
        acronym: office.acronym || '',
        description: office.description || '',
        is_active: office.is_active,
        display_order: office.display_order,
    });

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();

        form.put(`/offices/${office.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                router.visit('/offices');
            },
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs(office.id)}>
            <Head title="Edit Office" />

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto px-6 py-8">
                {/* Header */}
                <div className="flex items-center justify-between">
                    <div className="flex items-center gap-4">
                        <Link href="/offices">
                            <Button variant="ghost" size="icon">
                                <ArrowLeft className="h-4 w-4" />
                            </Button>
                        </Link>
                        <div>
                            <h1 className="text-2xl font-bold tracking-tight">Edit Office</h1>
                            <p className="text-muted-foreground">Update office information</p>
                        </div>
                    </div>
                </div>

                {/* Form */}
                <form onSubmit={handleSubmit} className="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle>Office Information</CardTitle>
                            <CardDescription>Basic information about the office</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="grid gap-4 md:grid-cols-2">
                                <div>
                                    <Label htmlFor="code">
                                        Office Code <span className="text-destructive">*</span>
                                    </Label>
                                    <Input
                                        id="code"
                                        value={form.data.code}
                                        onChange={(e) => form.setData('code', e.target.value)}
                                        placeholder="e.g., BAC-SEC"
                                        required
                                        maxLength={20}
                                        className={form.errors.code ? 'border-destructive' : ''}
                                    />
                                    {form.errors.code && (
                                        <p className="text-sm text-destructive mt-1">{form.errors.code}</p>
                                    )}
                                </div>

                                <div>
                                    <Label htmlFor="acronym">
                                        Acronym <span className="text-destructive">*</span>
                                    </Label>
                                    <Input
                                        id="acronym"
                                        value={form.data.acronym}
                                        onChange={(e) => form.setData('acronym', e.target.value)}
                                        placeholder="e.g., BAC-SEC"
                                        required
                                        maxLength={50}
                                        className={form.errors.acronym ? 'border-destructive' : ''}
                                    />
                                    {form.errors.acronym && (
                                        <p className="text-sm text-destructive mt-1">{form.errors.acronym}</p>
                                    )}
                                </div>
                            </div>

                            <div>
                                <Label htmlFor="name">
                                    Office Name <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="name"
                                    value={form.data.name}
                                    onChange={(e) => form.setData('name', e.target.value)}
                                    placeholder="e.g., BAC Secretariat"
                                    required
                                    maxLength={255}
                                    className={form.errors.name ? 'border-destructive' : ''}
                                />
                                {form.errors.name && (
                                    <p className="text-sm text-destructive mt-1">{form.errors.name}</p>
                                )}
                            </div>

                            <div>
                                <Label htmlFor="description">Description</Label>
                                <Textarea
                                    id="description"
                                    value={form.data.description || ''}
                                    onChange={(e) => form.setData('description', e.target.value)}
                                    placeholder="Optional description of this office"
                                    rows={3}
                                    className={form.errors.description ? 'border-destructive' : ''}
                                />
                                {form.errors.description && (
                                    <p className="text-sm text-destructive mt-1">{form.errors.description}</p>
                                )}
                            </div>

                            <div className="grid gap-4 md:grid-cols-2">
                                <div>
                                    <Label htmlFor="display_order">Display Order</Label>
                                    <Input
                                        id="display_order"
                                        type="number"
                                        min="0"
                                        value={form.data.display_order?.toString() || '0'}
                                        onChange={(e) => form.setData('display_order', parseInt(e.target.value) || 0)}
                                        placeholder="0"
                                        className={form.errors.display_order ? 'border-destructive' : ''}
                                    />
                                    {form.errors.display_order && (
                                        <p className="text-sm text-destructive mt-1">{form.errors.display_order}</p>
                                    )}
                                    <p className="text-sm text-muted-foreground mt-1">
                                        Used for ordering offices in lists. Lower numbers appear first.
                                    </p>
                                </div>

                                <div className="flex items-center space-x-2 pt-8">
                                    <Checkbox
                                        id="is_active"
                                        checked={form.data.is_active}
                                        onCheckedChange={(checked) => form.setData('is_active', checked as boolean)}
                                    />
                                    <Label htmlFor="is_active" className="text-sm font-normal cursor-pointer">
                                        Active
                                    </Label>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    {/* Form Actions */}
                    <div className="flex justify-end gap-2">
                        <Link href="/offices">
                            <Button type="button" variant="outline">
                                Cancel
                            </Button>
                        </Link>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? 'Updating...' : 'Update Office'}
                        </Button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
