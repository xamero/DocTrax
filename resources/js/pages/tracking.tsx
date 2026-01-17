import { Head, router } from '@inertiajs/react';
import { Clock, FileText, Search } from 'lucide-react';
import { useState, FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { trackingApi, type PublicTrackingInfo } from '@/lib/api';

interface Props {
    trackingNumber?: string;
    initialData?: PublicTrackingInfo;
}

const statusColors: Record<string, string> = {
    registered: 'bg-blue-100 text-blue-800',
    in_transit: 'bg-yellow-100 text-yellow-800',
    received: 'bg-green-100 text-green-800',
    under_review: 'bg-purple-100 text-purple-800',
    approved: 'bg-green-100 text-green-800',
    returned: 'bg-red-100 text-red-800',
    completed: 'bg-gray-100 text-gray-800',
};

export default function TrackingPage({ trackingNumber: initialTrackingNumber, initialData }: Props) {
    const [trackingNumber, setTrackingNumber] = useState(initialTrackingNumber || '');
    const [loading, setLoading] = useState(false);
    const [data, setData] = useState<PublicTrackingInfo | null>(initialData || null);
    const [error, setError] = useState<string | null>(null);

    const handleSearch = async (e: FormEvent) => {
        e.preventDefault();
        
        if (!trackingNumber.trim()) {
            setError('Please enter a tracking number');
            return;
        }

        setLoading(true);
        setError(null);

        try {
            const response = await trackingApi.track(trackingNumber.trim());
            if (response.data.success) {
                setData(response.data.data);
            } else {
                setError(response.data.error?.message || 'Failed to fetch tracking information');
                setData(null);
            }
        } catch (err: any) {
            setError(err.response?.data?.error?.message || 'Document not found');
            setData(null);
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="min-h-screen bg-background">
            <Head title="Track Document" />

            <div className="container mx-auto px-4 py-8 max-w-4xl">
                {/* Header */}
                <div className="text-center mb-8">
                    <h1 className="text-4xl font-bold tracking-tight mb-2">Document Tracking</h1>
                    <p className="text-muted-foreground">
                        Track the status of your procurement document
                    </p>
                </div>

                {/* Search Form */}
                <Card className="mb-6">
                    <CardContent className="pt-6">
                        <form onSubmit={handleSearch} className="flex gap-2">
                            <div className="relative flex-1">
                                <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    type="text"
                                    placeholder="Enter tracking number (e.g., BAC-2024-001234)"
                                    value={trackingNumber}
                                    onChange={(e) => setTrackingNumber(e.target.value.toUpperCase())}
                                    className="pl-10"
                                    disabled={loading}
                                />
                            </div>
                            <Button type="submit" disabled={loading}>
                                {loading ? 'Searching...' : 'Track'}
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                {/* Error Message */}
                {error && (
                    <Card className="mb-6 border-destructive">
                        <CardContent className="pt-6">
                            <p className="text-destructive">{error}</p>
                        </CardContent>
                    </Card>
                )}

                {/* Tracking Information */}
                {data && (
                    <div className="space-y-6">
                        {/* Document Info */}
                        <Card>
                            <CardHeader>
                                <div className="flex items-center justify-between">
                                    <div>
                                        <CardTitle>{data.title}</CardTitle>
                                        <CardDescription className="font-mono mt-1">
                                            {data.tracking_number}
                                        </CardDescription>
                                    </div>
                                    <Badge className={statusColors[data.status] || 'bg-gray-100 text-gray-800'}>
                                        {data.status.replace('_', ' ')}
                                    </Badge>
                                </div>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                {data.current_office && (
                                    <div>
                                        <p className="text-sm text-muted-foreground">Current Office</p>
                                        <p className="font-semibold">{data.current_office.name}</p>
                                    </div>
                                )}
                                <div className="grid grid-cols-2 gap-4 text-sm">
                                    <div>
                                        <p className="text-muted-foreground">Registered</p>
                                        <p>{new Date(data.registered_at).toLocaleDateString()}</p>
                                    </div>
                                    <div>
                                        <p className="text-muted-foreground">Last Updated</p>
                                        <p>{new Date(data.last_updated).toLocaleDateString()}</p>
                                    </div>
                                </div>
                            </CardContent>
                        </Card>

                        {/* Timeline */}
                        {data.timeline && data.timeline.length > 0 && (
                            <Card>
                                <CardHeader>
                                    <CardTitle>Document Timeline</CardTitle>
                                    <CardDescription>Office progression for this document</CardDescription>
                                </CardHeader>
                                <CardContent>
                                    <div className="space-y-4">
                                        {data.timeline.map((item, index) => (
                                            <div key={index} className="flex gap-4">
                                                <div className="flex flex-col items-center">
                                                    <div className={`h-10 w-10 rounded-full flex items-center justify-center ${
                                                        item.status === 'completed' 
                                                            ? 'bg-green-100 text-green-800' 
                                                            : 'bg-primary text-primary-foreground'
                                                    }`}>
                                                        <Clock className="h-4 w-4" />
                                                    </div>
                                                    {index < data.timeline!.length - 1 && (
                                                        <div className="w-0.5 h-full bg-border flex-1 my-2" />
                                                    )}
                                                </div>
                                                <div className="flex-1 pb-4">
                                                    <div className="flex items-center gap-2">
                                                        <p className="font-semibold">{item.office}</p>
                                                        <Badge variant="outline" className="text-xs">
                                                            {item.status}
                                                        </Badge>
                                                    </div>
                                                    <p className="text-sm text-muted-foreground">
                                                        {new Date(item.date).toLocaleString()}
                                                    </p>
                                                    {item.duration_hours && (
                                                        <p className="text-sm text-muted-foreground">
                                                            Processing time: {item.duration_hours} hours
                                                        </p>
                                                    )}
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </CardContent>
                            </Card>
                        )}
                    </div>
                )}

                {/* Empty State */}
                {!data && !error && !loading && (
                    <Card>
                        <CardContent className="pt-6 text-center">
                            <FileText className="mx-auto h-12 w-12 text-muted-foreground mb-4" />
                            <h3 className="text-lg font-semibold mb-2">Track Your Document</h3>
                            <p className="text-sm text-muted-foreground mb-4">
                                Enter a tracking number above to view document status and timeline
                            </p>
                        </CardContent>
                    </Card>
                )}
            </div>
        </div>
    );
}
