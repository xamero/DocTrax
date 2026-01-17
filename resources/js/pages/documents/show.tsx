import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    CheckCircle,
    Clock,
    FileText,
    Download,
    XCircle,
    Package,
    PackageCheck,
    Trash2,
    Printer
} from 'lucide-react';
import { useState } from 'react';

import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { type Document } from '@/lib/api';
import { dashboard } from '@/routes';
import documents from '@/routes/documents';
import { type BreadcrumbItem } from '@/types';

interface RouteProgressItem {
    sequence: number;
    office_id: number;
    office_name: string;
    office_acronym?: string;
    is_visited: boolean;
    is_completed: boolean;
    is_current: boolean;
    is_in_transit_to: boolean;
    is_origin?: boolean;
}

interface Props {
    canRouteDocument?: boolean;
    canReceiveDocument?: boolean;
    canPickupDocument?: boolean;
    canUnregisterDocument?: boolean;
    canForwardDocument?: boolean;
    canMarkAvailableForPickup?: boolean;
    canActionDocument?: boolean;
    canReturnDocument?: boolean;
    routeProgress?: RouteProgressItem[];
    document: Document & {
        logs?: Array<{
            id: number;
            action_type: string;
            action_description: string;
            previous_status?: string;
            new_status?: string;
            remarks?: string;
            created_at: string;
            user?: { name: string };
            office?: { name: string };
        }>;
        origin_office?: {
            id: number;
            name: string;
            acronym?: string;
        };
        route?: {
            offices?: Array<{
                sequence: number;
                office: {
                    id: number;
                    name: string;
                };
            }>;
        };
        attachments?: Array<{
            id: number;
            file_name: string;
            original_name: string;
            file_size: number;
            file_type: string;
            download_url?: string;
        }>;
        movements?: Array<{
            id: number;
            from_office?: { name: string };
            to_office?: { name: string };
            movement_type: string;
            moved_at: string;
            received_at?: string;
            elapsed_time_hours?: number;
        }>;
    };
}

const statusColors: Record<string, string> = {
    registered: 'bg-blue-100 text-blue-800',
    in_transit: 'bg-yellow-100 text-yellow-800',
    received: 'bg-green-100 text-green-800',
    under_review: 'bg-purple-100 text-purple-800',
    approved: 'bg-green-100 text-green-800',
    available_for_pickup: 'bg-orange-100 text-orange-800',
    returned: 'bg-red-100 text-red-800',
    completed: 'bg-gray-100 text-gray-800',
};

export default function DocumentShow({ 
    document, 
    canRouteDocument = false, 
    canReceiveDocument = false, 
    canPickupDocument = false, 
    canUnregisterDocument = false,
    canForwardDocument = false,
    canMarkAvailableForPickup = false,
    canActionDocument = false,
    canReturnDocument = false,
    routeProgress = [] 
}: Props) {
    const { auth } = usePage().props as { auth: { user: { id: number; office_id?: number } } };
    const [actionDialogOpen, setActionDialogOpen] = useState(false);
    const [returnDialogOpen, setReturnDialogOpen] = useState(false);
    const [forwardDialogOpen, setForwardDialogOpen] = useState(false);

    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: 'Dashboard',
            href: dashboard().url,
        },
        {
            title: 'Documents',
            href: documents.index().url,
        },
        {
            title: document.title,
            href: documents.show({ document: document.id }).url,
        },
    ];

    const actionForm = useForm({
        action_type: 'approved',
        remarks: '',
    });

    const routeForm = useForm({
        remarks: '',
    });

    const returnForm = useForm({
        return_type: 'previous_office',
        return_reason: '',
        remarks: '',
    });

    const forwardForm = useForm({
        remarks: '',
    });

    const receiveForm = useForm({});
    const pickupForm = useForm({
        remarks: '',
    });
    const availableForPickupForm = useForm({
        remarks: '',
    });

    const unregisterForm = useForm({});

    const canRoute = canRouteDocument && document.status === 'registered';
    
    // Use backend flags which already check office assignment
    const canReceive = canReceiveDocument;
    const canAction = canActionDocument;
    const canForward = canForwardDocument;
    const canMarkAvailableForPickupFlag = canMarkAvailableForPickup;
    const canPickup = canPickupDocument;
    const canReturn = canReturnDocument;

    const handleReceive = () => {
        receiveForm.post(`/documents/${document.id}/receive`, {
            preserveScroll: true,
            onSuccess: () => {
                router.reload();
            },
            onError: (errors) => {
                console.error('Receive document errors:', errors);
            },
        });
    };

    const handleAction = () => {
        actionForm.post(`/documents/${document.id}/action`, {
            preserveScroll: true,
            onSuccess: () => {
                setActionDialogOpen(false);
                actionForm.reset();
                router.reload();
            },
        });
    };

    const handleForward = () => {
        forwardForm.post(`/documents/${document.id}/forward`, {
            preserveScroll: true,
            onSuccess: () => {
                setForwardDialogOpen(false);
                forwardForm.reset();
                router.reload();
            },
            onError: (errors) => {
                console.error('Forward document errors:', errors);
            },
        });
    };

    const handleRoute = () => {
        routeForm.post(`/documents/${document.id}/route`, {
            preserveScroll: true,
            onSuccess: () => {
                routeForm.reset();
                router.reload();
            },
        });
    };

    const handleMarkAvailableForPickup = () => {
        availableForPickupForm.post(`/documents/${document.id}/mark-available-for-pickup`, {
            preserveScroll: true,
            onSuccess: () => {
                availableForPickupForm.reset();
                router.reload();
            },
        });
    };

    const handlePickup = () => {
        pickupForm.post(`/documents/${document.id}/pickup`, {
            preserveScroll: true,
            onSuccess: () => {
                pickupForm.reset();
                router.reload();
            },
        });
    };

    const handleReturn = () => {
        returnForm.post(`/documents/${document.id}/return`, {
            preserveScroll: true,
            onSuccess: () => {
                setReturnDialogOpen(false);
                returnForm.reset();
                router.reload();
            },
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Document ${document.tracking_number}`}>
                <style dangerouslySetInnerHTML={{
                    __html: `
                        @keyframes moveRight {
                            0% {
                                transform: translateX(-50%);
                            }
                            100% {
                                transform: translateX(calc(100% + 50%));
                            }
                        }
                    `
                }} />
            </Head>

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto px-6 py-8">
                {/* Header */}
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-3xl font-bold tracking-tight">{document.title}</h1>
                        <p className="text-muted-foreground">
                            {document.tracking_number}
                        </p>
                    </div>
                    <Badge className={statusColors[document.status] || 'bg-gray-100 text-gray-800'}>
                        {document.status.replace('_', ' ')}
                    </Badge>
                </div>

                {/* Route Progress Indicator - Train Station Style */}
                {routeProgress && routeProgress.length > 0 && (
                    <Card className="border-2">
                        <CardContent className="p-6">
                            <div className="mb-4 flex items-center justify-between">
                                <div>
                                    <h3 className="text-lg font-semibold">Document Route</h3>
                                    <p className="text-sm text-muted-foreground">
                                        Complete journey through all offices
                                    </p>
                                </div>
                                {document.status === 'in_transit' && (
                                    <Badge variant="outline" className="text-xs bg-yellow-50 text-yellow-800 border-yellow-300">
                                        <Clock className="h-3 w-3 mr-1" />
                                        In Transit
                                    </Badge>
                                )}
                            </div>

                            <div className="relative overflow-hidden">
                                {/* Horizontal Scroll Container */}
                                <div className="flex items-start justify-start gap-2 overflow-x-auto overflow-y-hidden pb-4 px-2 scrollbar-thin">
                                    {routeProgress.map((item, index) => {
                                        const isLast = index === routeProgress.length - 1;
                                        const prevItem = index > 0 ? routeProgress[index - 1] : null;
                                        
                                        // Connection is active (in transit) if:
                                        // 1. This office is the target of in-transit (is_in_transit_to = true), OR
                                        // 2. Previous office is current and document is in transit (regardless of visited status)
                                        const isConnectionActive = item.is_in_transit_to || 
                                            (prevItem && prevItem.is_current && document.status === 'in_transit');
                                        
                                        // Segment is completed only if the destination office (this item) has been completed
                                        // AND the document is not currently in transit on this segment
                                        const isSegmentCompleted = item.is_completed && !isConnectionActive;
                                        
                                        // Segment is visited (but not completed) if the office has been visited but not approved
                                        // AND the document is not currently in transit on this segment
                                        // AND the previous office is not the current office (to avoid showing blue when in transit)
                                        const isSegmentVisited = item.is_visited && !item.is_completed && !isConnectionActive && 
                                            !(prevItem && prevItem.is_current);

                                        // Determine status text
                                        const getStatusText = () => {
                                            if (item.is_origin) {
                                                return 'Origin';
                                            }
                                            if (item.is_completed) {
                                                return 'Completed';
                                            }
                                            if (item.is_current) {
                                                return 'Current';
                                            }
                                            if (item.is_visited) {
                                                return 'Visited';
                                            }
                                            return 'Pending';
                                        };

                                        return (
                                            <div key={item.office_id} className="flex items-center flex-shrink-0">
                                                {/* Office Station Card */}
                                                <div className="flex flex-col items-center">
                                                    {/* Office Info Card - Rectangle with pulsing effect */}
                                                    <div className={`
                                                        relative text-center px-4 py-3 rounded-lg border-2 min-w-[140px] max-w-[160px]
                                                        transition-all duration-300
                                                        ${item.is_current 
                                                            ? 'bg-red-50 border-red-500 shadow-lg' 
                                                            : item.is_completed
                                                            ? 'bg-green-50 border-green-300 shadow-md'
                                                            : item.is_visited
                                                            ? 'bg-blue-50 border-blue-300 shadow-sm'
                                                            : 'bg-muted/30 border-border opacity-75'
                                                        }
                                                    `}>
                                                        {/* Pulsing background effect on current office - contained within card bounds */}
                                                        {item.is_current && (
                                                            <div className="absolute inset-0 rounded-lg bg-red-100/50 animate-pulse pointer-events-none"></div>
                                                        )}
                                                        
                                                        <p className="text-sm font-bold leading-tight mb-1 relative z-10">
                                                            {item.office_acronym || item.office_name}
                                                        </p>
                                                        {item.office_acronym && (
                                                            <p className="text-[10px] text-muted-foreground line-clamp-2 leading-tight mb-2 relative z-10">
                                                                {item.office_name}
                                                            </p>
                                                        )}
                                                        <p className={`text-xs font-semibold mt-1 relative z-10 ${
                                                            item.is_completed ? 'text-green-700' :
                                                            item.is_current ? 'text-red-700' :
                                                            item.is_visited ? 'text-blue-700' :
                                                            'text-muted-foreground'
                                                        }`}>
                                                            {getStatusText()}
                                                        </p>
                                                    </div>
                                                </div>

                                                {/* Connection Track - Vertically Centered */}
                                                {!isLast && (
                                                    <div className="flex items-center mx-3 min-w-[80px] self-center">
                                                        <div className="flex-1 h-2 relative bg-muted/50 rounded-full overflow-hidden">
                                                            {/* Track Base */}
                                                            <div className="absolute inset-0 bg-border/30 rounded-full"></div>
                                                            
                                                            {/* Completed Segment (green) - destination office has completed */}
                                                            {isSegmentCompleted && (
                                                                <div className="absolute inset-y-0 left-0 bg-green-500 rounded-full" style={{ width: '100%' }}></div>
                                                            )}
                                                            
                                                            {/* Visited Segment (blue) - destination office visited but not completed */}
                                                            {isSegmentVisited && (
                                                                <div className="absolute inset-y-0 left-0 bg-blue-500 rounded-full" style={{ width: '100%' }}></div>
                                                            )}
                                                            
                                                            {/* Active Connection - Moving Animation (only when in transit) */}
                                                            {isConnectionActive && (
                                                                <>
                                                                    {/* Base active track */}
                                                                    <div className="absolute inset-y-0 left-0 bg-primary/30 rounded-full" style={{ width: '100%' }}></div>
                                                                    
                                                                    {/* Moving wave effect */}
                                                                    <div 
                                                                        className="absolute inset-y-0 left-0 bg-primary rounded-full"
                                                                        style={{
                                                                            width: '40%',
                                                                            animation: 'moveRight 2s linear infinite',
                                                                            willChange: 'transform',
                                                                        }}
                                                                    ></div>
                                                                    
                                                                    {/* Moving dot indicator */}
                                                                    <div 
                                                                        className="absolute top-1/2 -translate-y-1/2 w-3 h-3 bg-primary rounded-full shadow-lg z-10"
                                                                        style={{
                                                                            animation: 'moveRight 2s linear infinite',
                                                                            left: '0',
                                                                            willChange: 'transform',
                                                                        }}
                                                                    >
                                                                        <div className="absolute inset-0 bg-primary rounded-full animate-ping opacity-50"></div>
                                                                    </div>
                                                                </>
                                                            )}
                                                        </div>
                                                        
                                                        {/* Direction Arrow */}
                                                        {document.status === 'in_transit' && isConnectionActive ? (
                                                            <ArrowRight className="h-5 w-5 text-primary mx-2 animate-pulse flex-shrink-0" />
                                                        ) : (
                                                            <ArrowRight className="h-4 w-4 text-muted-foreground mx-2 flex-shrink-0 opacity-50" />
                                                        )}
                                                    </div>
                                                )}
                                            </div>
                                        );
                                    })}
                                </div>
                                
                                {/* Legend */}
                                <div className="mt-6 pt-4 border-t flex flex-wrap gap-4 text-xs">
                                    <div className="flex items-center gap-2">
                                        <div className="w-4 h-4 rounded-full bg-green-500 border-2 border-green-600"></div>
                                        <span>Completed</span>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <div className="w-4 h-4 rounded-full bg-blue-500 border-2 border-blue-600"></div>
                                        <span>Visited</span>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <div className="w-4 h-4 rounded-full bg-red-500 border-2 border-red-600"></div>
                                        <span>Current Location</span>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <div className="w-4 h-4 rounded-full bg-muted/50 border-2 border-border"></div>
                                        <span>Upcoming</span>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                )}

                {/* Error Messages */}
                {receiveForm.errors.receive && (
                    <Alert variant="destructive">
                        <AlertDescription>{receiveForm.errors.receive}</AlertDescription>
                    </Alert>
                )}
                {unregisterForm.errors.unregister && (
                    <Alert variant="destructive">
                        <AlertDescription>{unregisterForm.errors.unregister}</AlertDescription>
                    </Alert>
                )}

                {/* Action Buttons */}
                <div className="flex gap-2">
                    {canRoute && (
                        <Button onClick={handleRoute}>
                            <ArrowRight className="mr-2 h-4 w-4" />
                            Route Document
                        </Button>
                    )}
                    {canReceive && (
                        <Button onClick={handleReceive} disabled={receiveForm.processing}>
                            <CheckCircle className="mr-2 h-4 w-4" />
                            {receiveForm.processing ? 'Processing...' : 'Receive Document'}
                        </Button>
                    )}
                    {canAction && (
                        <Button onClick={() => setActionDialogOpen(true)}>
                            <FileText className="mr-2 h-4 w-4" />
                            Take Action
                        </Button>
                    )}
                    {canForward && (
                        <Button onClick={() => setForwardDialogOpen(true)} variant="default">
                            <ArrowRight className="mr-2 h-4 w-4" />
                            Forward to Next Office
                        </Button>
                    )}
                    {canMarkAvailableForPickupFlag && (
                        <Button onClick={handleMarkAvailableForPickup} variant="outline" disabled={availableForPickupForm.processing}>
                            <Package className="mr-2 h-4 w-4" />
                            {availableForPickupForm.processing ? 'Processing...' : 'Mark Available for Pickup'}
                        </Button>
                    )}
                    {canPickup && (
                        <Button onClick={handlePickup} variant="default" disabled={pickupForm.processing}>
                            <PackageCheck className="mr-2 h-4 w-4" />
                            {pickupForm.processing ? 'Processing...' : 'Pick Up Document'}
                        </Button>
                    )}
                    {canReturn && (
                        <Button onClick={() => setReturnDialogOpen(true)} variant="destructive">
                            <XCircle className="mr-2 h-4 w-4" />
                            Return Document
                        </Button>
                    )}
                    {canUnregisterDocument && (
                        <Button 
                            onClick={() => {
                                if (confirm('Are you sure you want to unregister this document? This action cannot be undone.')) {
                                    unregisterForm.post(`/documents/${document.id}/unregister`, {
                                        preserveScroll: true,
                                        onSuccess: () => {
                                            router.visit('/documents');
                                        },
                                        onError: (errors) => {
                                            console.error('Unregister errors:', errors);
                                        },
                                    });
                                }
                            }}
                            variant="destructive"
                            disabled={unregisterForm.processing}
                        >
                            <Trash2 className="mr-2 h-4 w-4" />
                            {unregisterForm.processing ? 'Unregistering...' : 'Unregister Document'}
                        </Button>
                    )}
                    <Button 
                        variant="outline"
                        onClick={() => window.open(`/documents/${document.id}/routing-slip`, '_blank')}
                    >
                        <Printer className="mr-2 h-4 w-4" />
                        Print Routing Slip
                    </Button>
                </div>

                <div className="grid gap-6 md:grid-cols-2">
                    {/* Document Details */}
                    <Card>
                        <CardHeader>
                            <CardTitle>Document Information</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div>
                                <Label className="text-muted-foreground">Tracking Number</Label>
                                <p className="font-mono">{document.tracking_number}</p>
                            </div>
                            <div>
                                <Label className="text-muted-foreground">Title</Label>
                                <p>{document.title}</p>
                            </div>
                            {document.description && (
                                <div>
                                    <Label className="text-muted-foreground">Description</Label>
                                    <p>{document.description}</p>
                                </div>
                            )}
                            <div>
                                <Label className="text-muted-foreground">Procurement Type</Label>
                                <p className="capitalize">{document.procurement_type.replace('_', ' ')}</p>
                            </div>
                            <div>
                                <Label className="text-muted-foreground">Amount</Label>
                                <p className="font-semibold">₱{document.amount.toLocaleString()}</p>
                            </div>
                            <div>
                                <Label className="text-muted-foreground">Registered At</Label>
                                <p>{new Date(document.registered_at).toLocaleString()}</p>
                            </div>
                            {document.completed_at && (
                                <div>
                                    <Label className="text-muted-foreground">Completed At</Label>
                                    <p>{new Date(document.completed_at).toLocaleString()}</p>
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    {/* Route & Office Info */}
                    <Card>
                        <CardHeader>
                            <CardTitle>Route & Office</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {document.current_office && (
                                <div>
                                    <Label className="text-muted-foreground">Current Office</Label>
                                    <p className="font-semibold">{document.current_office.name}</p>
                                </div>
                            )}
                            {document.origin_office && (
                                <div>
                                    <Label className="text-muted-foreground">Origin Office</Label>
                                    <p>{document.origin_office.name}</p>
                                </div>
                            )}
                            {document.route && (
                                <div>
                                    <Label className="text-muted-foreground">Route</Label>
                                    <p>{document.route.name || document.route.code}</p>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </div>

                {/* Timeline */}
                <Card>
                    <CardHeader>
                        <CardTitle>Document Timeline</CardTitle>
                        <CardDescription>History of document movements</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div className="space-y-4">
                            {/* Origin Office - Always show first */}
                            {document.origin_office && (
                                <div className="flex gap-4">
                                    <div className="flex flex-col items-center">
                                        <div className="h-10 w-10 rounded-full bg-green-100 text-green-800 flex items-center justify-center border-2 border-green-300">
                                            <FileText className="h-4 w-4" />
                                        </div>
                                        {document.movements && document.movements.length > 0 && (
                                            <div className="w-0.5 h-full bg-border flex-1 my-2" />
                                        )}
                                    </div>
                                    <div className="flex-1 pb-4">
                                        <div className="flex items-center gap-2">
                                            <p className="font-semibold">
                                                {document.origin_office.name} (Origin Office)
                                            </p>
                                            <Badge variant="outline" className="text-xs bg-green-50">
                                                Registered
                                            </Badge>
                                        </div>
                                        <p className="text-sm text-muted-foreground">
                                            Document registered at origin office
                                        </p>
                                        {document.registered_at && (
                                            <p className="text-sm text-muted-foreground">
                                                Registered: {new Date(document.registered_at).toLocaleString()}
                                            </p>
                                        )}
                                    </div>
                                </div>
                            )}

                            {/* Merge movements and actions chronologically */}
                            {(() => {
                                const timelineItems: Array<{
                                    type: 'movement' | 'action';
                                    id: number;
                                    timestamp: string;
                                    data: any;
                                }> = [];

                                // Add movements
                                if (document.movements) {
                                    document.movements.forEach((movement) => {
                                        timelineItems.push({
                                            type: 'movement',
                                            id: movement.id,
                                            timestamp: movement.moved_at,
                                            data: movement,
                                        });
                                    });
                                }

                                // Add actions (from logs)
                                if (document.logs) {
                                    document.logs
                                        .filter((log) => ['document_reviewed', 'document_approved', 'document_returned'].includes(log.action_type))
                                        .forEach((log) => {
                                            timelineItems.push({
                                                type: 'action',
                                                id: log.id,
                                                timestamp: log.created_at,
                                                data: log,
                                            });
                                        });
                                }

                                // Sort by timestamp
                                timelineItems.sort((a, b) => new Date(a.timestamp).getTime() - new Date(b.timestamp).getTime());

                                return timelineItems.map((item, index) => {
                                    if (item.type === 'movement') {
                                        const movement = item.data;
                                        return (
                                            <div key={`movement-${movement.id}`} className="flex gap-4">
                                                <div className="flex flex-col items-center">
                                                    <div className="h-10 w-10 rounded-full bg-primary flex items-center justify-center">
                                                        <Clock className="h-4 w-4 text-primary-foreground" />
                                                    </div>
                                                    {index < timelineItems.length - 1 && (
                                                        <div className="w-0.5 h-full bg-border flex-1 my-2" />
                                                    )}
                                                </div>
                                                <div className="flex-1 pb-4">
                                                    <div className="flex items-center gap-2">
                                                        {movement.from_office ? (
                                                            <p className="font-semibold">
                                                                {movement.from_office.name} → {movement.to_office?.name}
                                                            </p>
                                                        ) : (
                                                            <p className="font-semibold">
                                                                {document.origin_office?.name || 'Origin'} → {movement.to_office?.name}
                                                            </p>
                                                        )}
                                                        <Badge variant="outline" className="text-xs">
                                                            {movement.movement_type === 'initial' ? 'Routed' : movement.movement_type === 'pickup' ? 'Picked Up' : movement.movement_type}
                                                        </Badge>
                                                    </div>
                                                    <p className="text-sm text-muted-foreground">
                                                        {movement.movement_type === 'pickup' ? 'Picked up' : 'Routed'}: {new Date(movement.moved_at).toLocaleString()}
                                                    </p>
                                                    {movement.received_at && (
                                                        <p className="text-sm text-muted-foreground">
                                                            Received: {new Date(movement.received_at).toLocaleString()}
                                                        </p>
                                                    )}
                                                    {movement.elapsed_time_hours && movement.elapsed_time_hours > 0 && (
                                                        <p className="text-sm font-medium text-primary">
                                                            Transit time: {movement.elapsed_time_hours} hours
                                                        </p>
                                                    )}
                                                </div>
                                            </div>
                                        );
                                    } else {
                                        const log = item.data;
                                        return (
                                            <div key={`action-${log.id}`} className="flex gap-4">
                                                <div className="flex flex-col items-center">
                                                    <div className="h-10 w-10 rounded-full bg-purple-100 text-purple-800 flex items-center justify-center border-2 border-purple-300">
                                                        <FileText className="h-4 w-4" />
                                                    </div>
                                                    {index < timelineItems.length - 1 && (
                                                        <div className="w-0.5 h-full bg-border flex-1 my-2" />
                                                    )}
                                                </div>
                                                <div className="flex-1 pb-4">
                                                    <div className="flex items-center gap-2">
                                                        <p className="font-semibold">
                                                            {log.action_description}
                                                        </p>
                                                        <Badge variant="outline" className="text-xs bg-purple-50">
                                                            {log.action_type.replace('document_', '').replace('_', ' ')}
                                                        </Badge>
                                                    </div>
                                                    {log.office && (
                                                        <p className="text-sm text-muted-foreground">
                                                            Office: {log.office.name}
                                                        </p>
                                                    )}
                                                    {log.user && (
                                                        <p className="text-sm text-muted-foreground">
                                                            By: {log.user.name}
                                                        </p>
                                                    )}
                                                    <p className="text-sm text-muted-foreground">
                                                        {new Date(log.created_at).toLocaleString()}
                                                    </p>
                                                    {log.remarks && (
                                                        <p className="text-sm text-muted-foreground italic">
                                                            Remarks: {log.remarks}
                                                        </p>
                                                    )}
                                                </div>
                                            </div>
                                        );
                                    }
                                });
                            })()}
                        </div>
                    </CardContent>
                </Card>

                {/* Attachments */}
                {document.attachments && document.attachments.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Attachments</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="space-y-2">
                                {document.attachments.map((attachment) => (
                                    <div key={attachment.id} className="flex items-center justify-between p-2 border rounded">
                                        <div className="flex items-center gap-2">
                                            <FileText className="h-4 w-4 text-muted-foreground" />
                                            <div>
                                                <p className="text-sm font-medium">{attachment.original_name}</p>
                                                <p className="text-xs text-muted-foreground">
                                                    {(attachment.file_size / 1024).toFixed(2)} KB
                                                </p>
                                            </div>
                                        </div>
                                        {attachment.download_url && (
                                            <Button variant="ghost" size="sm" asChild>
                                                <a href={attachment.download_url} download>
                                                    <Download className="h-4 w-4" />
                                                </a>
                                            </Button>
                                        )}
                                    </div>
                                ))}
                            </div>
                        </CardContent>
                    </Card>
                )}
            </div>

            {/* Action Dialog */}
            <Dialog open={actionDialogOpen} onOpenChange={setActionDialogOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Take Action on Document</DialogTitle>
                        <DialogDescription>Record an action taken on this document</DialogDescription>
                    </DialogHeader>
                    <form onSubmit={(e) => { e.preventDefault(); handleAction(); }}>
                        <div className="space-y-4">
                            <div>
                                <Label htmlFor="action_type">Action Type</Label>
                                <Select
                                    value={actionForm.data.action_type}
                                    onValueChange={(value) => actionForm.setData('action_type', value)}
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="reviewed">Reviewed</SelectItem>
                                        <SelectItem value="approved">Approved</SelectItem>
                                        <SelectItem value="on_hold">On Hold</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div>
                                <Label htmlFor="remarks">Remarks</Label>
                                <Textarea
                                    id="remarks"
                                    value={actionForm.data.remarks}
                                    onChange={(e) => actionForm.setData('remarks', e.target.value)}
                                    placeholder="Enter remarks..."
                                />
                            </div>
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setActionDialogOpen(false)}>
                                Cancel
                            </Button>
                            <Button type="submit" disabled={actionForm.processing}>
                                {actionForm.processing ? 'Processing...' : 'Submit Action'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Forward Dialog */}
            <Dialog open={forwardDialogOpen} onOpenChange={setForwardDialogOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Forward Document</DialogTitle>
                        <DialogDescription>Forward this document to the next office in the route</DialogDescription>
                    </DialogHeader>
                    <form onSubmit={(e) => { 
                        e.preventDefault(); 
                        handleForward(); 
                    }}>
                        <div className="space-y-4 py-4">
                            <div>
                                <Label htmlFor="forward_remarks">Remarks (Optional)</Label>
                                <Textarea
                                    id="forward_remarks"
                                    value={forwardForm.data.remarks}
                                    onChange={(e) => forwardForm.setData('remarks', e.target.value)}
                                    placeholder="Enter remarks..."
                                    disabled={forwardForm.processing}
                                />
                                {forwardForm.errors.forward && (
                                    <p className="text-sm text-destructive mt-1">{forwardForm.errors.forward}</p>
                                )}
                            </div>
                        </div>
                        <DialogFooter>
                            <Button 
                                type="button" 
                                variant="outline" 
                                onClick={() => {
                                    setForwardDialogOpen(false);
                                    forwardForm.reset();
                                }}
                                disabled={forwardForm.processing}
                            >
                                Cancel
                            </Button>
                            <Button type="submit" disabled={forwardForm.processing}>
                                {forwardForm.processing ? 'Processing...' : 'Forward Document'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Return Dialog */}
            <Dialog open={returnDialogOpen} onOpenChange={setReturnDialogOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Return Document</DialogTitle>
                        <DialogDescription>Return this document to the previous office, sender, or end user</DialogDescription>
                    </DialogHeader>
                    <form onSubmit={(e) => { e.preventDefault(); handleReturn(); }}>
                        <div className="space-y-4">
                            <div>
                                <Label htmlFor="return_type">Return To *</Label>
                                <Select
                                    value={returnForm.data.return_type}
                                    onValueChange={(value) => returnForm.setData('return_type', value)}
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="previous_office">Previous Office</SelectItem>
                                        <SelectItem value="sender">Sender (Office that forwarded)</SelectItem>
                                        <SelectItem value="end_user">End User (Initiating Office)</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div>
                                <Label htmlFor="return_reason">Return Reason *</Label>
                                <Textarea
                                    id="return_reason"
                                    value={returnForm.data.return_reason}
                                    onChange={(e) => returnForm.setData('return_reason', e.target.value)}
                                    placeholder="Enter return reason..."
                                    required
                                />
                            </div>
                            <div>
                                <Label htmlFor="return_remarks">Remarks (Optional)</Label>
                                <Textarea
                                    id="return_remarks"
                                    value={returnForm.data.remarks}
                                    onChange={(e) => returnForm.setData('remarks', e.target.value)}
                                    placeholder="Enter remarks..."
                                />
                            </div>
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setReturnDialogOpen(false)}>
                                Cancel
                            </Button>
                            <Button type="submit" variant="destructive" disabled={returnForm.processing}>
                                {returnForm.processing ? 'Processing...' : 'Return Document'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
