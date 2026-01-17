import { router, useForm } from '@inertiajs/react';
import { ArrowLeft, FileText, Upload, Plus, X } from 'lucide-react';
import { FormEvent, useState } from 'react';

import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { cn } from '@/lib/utils';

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

interface DocumentCreateModalProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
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

export default function DocumentCreateModal({
    open,
    onOpenChange,
    routes,
}: DocumentCreateModalProps) {
    const form = useForm({
        title: '',
        description: '',
        procurement_type: '',
        amount: '',
        route_id: '',
        origin_office_id: '',
        attachments: [] as string[],
    });

    const [selectedRoute, setSelectedRoute] = useState<Route | null>(null);
    const [attachmentNames, setAttachmentNames] = useState<string[]>([]);
    const [newAttachmentName, setNewAttachmentName] = useState('');

    // Common attachment name suggestions
    const commonAttachmentNames = [
        'Purchase Request Letter',
        'Budget Proposal',
        'Project Proposal',
        'Technical Specifications',
        'BAC Resolution',
        'Abstract of Quotations',
        'Request for Quotation',
        'Bid Documents',
        'Purchase Order',
        'Delivery Receipt',
        'Inspection Report',
        'Acceptance Report',
        'Certificate of Completion',
        'Justification',
        'Office Order',
        'Memorandum',
    ];

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();

        // Include attachments in form data
        form.setData('attachments', attachmentNames);

        form.post('/documents', {
            preserveScroll: true,
            onSuccess: () => {
                // Reset form
                form.reset();
                setSelectedRoute(null);
                setAttachmentNames([]);
                setNewAttachmentName('');
                
                // Close modal
                onOpenChange(false);
            },
        });
    };

    const handleAddAttachment = () => {
        const trimmed = newAttachmentName.trim();
        if (trimmed && !attachmentNames.includes(trimmed)) {
            setAttachmentNames([...attachmentNames, trimmed]);
            setNewAttachmentName('');
        }
    };

    const handleRemoveAttachment = (index: number) => {
        setAttachmentNames(attachmentNames.filter((_, i) => i !== index));
    };

    const handleSelectSuggestion = (suggestion: string) => {
        if (!attachmentNames.includes(suggestion)) {
            setAttachmentNames([...attachmentNames, suggestion]);
        }
    };

    const handleRouteChange = (routeId: string) => {
        form.setData('route_id', routeId);
        const route = routes.find((r) => r.id === parseInt(routeId));
        setSelectedRoute(route || null);
    };

    const handleClose = () => {
        if (!form.processing) {
            form.reset();
            setSelectedRoute(null);
            setAttachmentNames([]);
            setNewAttachmentName('');
            onOpenChange(false);
        }
    };

    return (
        <Dialog open={open} onOpenChange={handleClose}>
            <DialogContent className="max-w-7xl max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Register New Document</DialogTitle>
                    <DialogDescription>
                        Register a new procurement document for tracking
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={handleSubmit} className="space-y-6">
                    <div className="grid gap-6 md:grid-cols-2">
                        {/* Document Information */}
                        <div className="space-y-4">
                            <div>
                                <Label htmlFor="modal-title">
                                    Document Title <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="modal-title"
                                    value={form.data.title}
                                    onChange={(e) => form.setData('title', e.target.value)}
                                    placeholder="e.g., Procurement of Office Equipment"
                                    required
                                    maxLength={500}
                                    className={form.errors.title ? 'border-destructive' : ''}
                                />
                                {form.errors.title && (
                                    <p className="text-sm text-destructive mt-1">
                                        {form.errors.title}
                                    </p>
                                )}
                            </div>

                            <div>
                                <Label htmlFor="modal-description">Description</Label>
                                <Textarea
                                    id="modal-description"
                                    value={form.data.description}
                                    onChange={(e) => form.setData('description', e.target.value)}
                                    placeholder="Additional details about this procurement..."
                                    rows={4}
                                />
                                {form.errors.description && (
                                    <p className="text-sm text-destructive mt-1">
                                        {form.errors.description}
                                    </p>
                                )}
                            </div>

                            <div>
                                <Label htmlFor="modal-procurement-type">
                                    Procurement Type <span className="text-destructive">*</span>
                                </Label>
                                <Select
                                    value={form.data.procurement_type}
                                    onValueChange={(value) =>
                                        form.setData('procurement_type', value)
                                    }
                                    required
                                >
                                    <SelectTrigger
                                        className={
                                            form.errors.procurement_type ? 'border-destructive' : ''
                                        }
                                    >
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
                                    <p className="text-sm text-destructive mt-1">
                                        {form.errors.procurement_type}
                                    </p>
                                )}
                            </div>

                            <div>
                                <Label htmlFor="modal-amount">
                                    Amount (PHP) <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="modal-amount"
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
                                    <p className="text-sm text-destructive mt-1">
                                        {form.errors.amount}
                                    </p>
                                )}
                            </div>
                        </div>

                        {/* Route Selection */}
                        <div className="space-y-4">
                            <div>
                                <Label htmlFor="modal-route">
                                    Route <span className="text-destructive">*</span>
                                </Label>
                                <Select
                                    value={form.data.route_id}
                                    onValueChange={handleRouteChange}
                                    required
                                >
                                    <SelectTrigger
                                        className={cn(
                                            form.errors.route_id ? 'border-destructive' : '',
                                            'min-h-[3rem] h-auto py-2 [&>span]:line-clamp-2 [&>span]:text-left [&>span]:break-words'
                                        )}
                                    >
                                        <SelectValue placeholder="Select a route">
                                            {selectedRoute && (
                                                <div className="flex flex-col text-left">
                                                    <span className="font-medium">{selectedRoute.name}</span>
                                                    {selectedRoute.procurement_type && (
                                                        <span className="text-xs text-muted-foreground">
                                                            {
                                                                procurementTypes.find(
                                                                    (t) => t.value === selectedRoute.procurement_type
                                                                )?.label
                                                            }
                                                        </span>
                                                    )}
                                                </div>
                                            )}
                                        </SelectValue>
                                    </SelectTrigger>
                                    <SelectContent>
                                        {routes.map((route) => (
                                            <SelectItem key={route.id} value={route.id.toString()}>
                                                <div className="flex flex-col">
                                                    <span className="font-medium">{route.name}</span>
                                                    {route.procurement_type && (
                                                        <span className="text-xs text-muted-foreground">
                                                            {
                                                                procurementTypes.find(
                                                                    (t) => t.value === route.procurement_type
                                                                )?.label
                                                            }
                                                        </span>
                                                    )}
                                                </div>
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {form.errors.route_id && (
                                    <p className="text-sm text-destructive mt-1">
                                        {form.errors.route_id}
                                    </p>
                                )}
                                {selectedRoute?.description && (
                                    <p className="text-sm text-muted-foreground mt-2">
                                        {selectedRoute.description}
                                    </p>
                                )}
                            </div>

                            {/* Route Preview */}
                            {selectedRoute &&
                                selectedRoute.offices &&
                                selectedRoute.offices.length > 0 && (
                                    <div className="mt-4 p-4 bg-muted rounded-lg">
                                        <Label className="text-sm font-semibold mb-2 block">
                                            Route Sequence
                                        </Label>
                                        <div className="space-y-2">
                                            {selectedRoute.offices
                                                .sort((a, b) => a.sequence - b.sequence)
                                                .map((routeOffice, index) => (
                                                    <div
                                                        key={routeOffice.id}
                                                        className="flex items-center gap-2 text-sm"
                                                    >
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
                                        <strong>Note:</strong> After registration, the document will
                                        be automatically assigned to the first office in the selected
                                        route and a tracking number will be generated.
                                    </p>
                                </div>
                            )}
                        </div>
                    </div>

                    {/* Attachments Section */}
                    <div className="space-y-4 border-t pt-4">
                        <div>
                            <Label className="text-base font-semibold">Attachments</Label>
                            <p className="text-sm text-muted-foreground mt-1">
                                List the names of documents/attachments included in this procurement package
                            </p>
                        </div>

                        {/* Suggested Attachment Names */}
                        {commonAttachmentNames.length > 0 && (
                            <div>
                                <Label className="text-sm font-medium mb-2 block">
                                    Quick Add (Click to add):
                                </Label>
                                <div className="flex flex-wrap gap-2">
                                    {commonAttachmentNames
                                        .filter((name) => !attachmentNames.includes(name))
                                        .map((suggestion) => (
                                            <Button
                                                key={suggestion}
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                onClick={() => handleSelectSuggestion(suggestion)}
                                                className="text-xs"
                                            >
                                                {suggestion}
                                            </Button>
                                        ))}
                                </div>
                            </div>
                        )}

                        {/* Add Custom Attachment */}
                        <div className="flex gap-2">
                            <Input
                                placeholder="Enter attachment name (e.g., Purchase Request Letter)"
                                value={newAttachmentName}
                                onChange={(e) => setNewAttachmentName(e.target.value)}
                                onKeyPress={(e) => {
                                    if (e.key === 'Enter') {
                                        e.preventDefault();
                                        handleAddAttachment();
                                    }
                                }}
                            />
                            <Button
                                type="button"
                                onClick={handleAddAttachment}
                                variant="outline"
                                disabled={!newAttachmentName.trim() || attachmentNames.includes(newAttachmentName.trim())}
                            >
                                <Plus className="h-4 w-4" />
                            </Button>
                        </div>

                        {/* List of Added Attachments */}
                        {attachmentNames.length > 0 && (
                            <div className="space-y-2">
                                <Label className="text-sm font-medium">Added Attachments:</Label>
                                <div className="space-y-2">
                                    {attachmentNames.map((name, index) => (
                                        <div
                                            key={index}
                                            className="flex items-center justify-between p-2 bg-muted rounded-md"
                                        >
                                            <span className="text-sm flex items-center gap-2">
                                                <FileText className="h-4 w-4 text-muted-foreground" />
                                                {name}
                                            </span>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                onClick={() => handleRemoveAttachment(index)}
                                                className="h-6 w-6 text-destructive hover:text-destructive"
                                            >
                                                <X className="h-4 w-4" />
                                            </Button>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>

                    {/* Error Messages */}
                    {form.hasErrors && (
                        <Alert variant="destructive">
                            <AlertDescription>
                                Please fix the errors above before submitting.
                            </AlertDescription>
                        </Alert>
                    )}

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={handleClose}
                            disabled={form.processing}
                        >
                            Cancel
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
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
