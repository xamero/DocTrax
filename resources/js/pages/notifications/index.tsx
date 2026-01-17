import { Head, Link, router } from '@inertiajs/react';
import { Bell, Check, FileText } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';

interface Notification {
    id: number;
    type: string;
    title: string;
    message: string;
    is_read: boolean;
    read_at: string | null;
    created_at: string;
    document: {
        id: number;
        tracking_number: string;
        title: string;
        route?: {
            name: string;
        };
        current_office?: {
            name: string;
        };
    };
}

interface Props {
    notifications: {
        data: Notification[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
}

export default function NotificationsIndex({ notifications }: Props) {
    const markAsRead = (notificationId: number) => {
        router.post(`/notifications/${notificationId}/mark-as-read`, {}, {
            preserveScroll: true,
            onSuccess: () => {
                router.reload({ only: ['notifications', 'unreadNotificationCount'] });
            },
        });
    };

    const markAllAsRead = () => {
        router.post('/notifications/mark-all-as-read', {}, {
            preserveScroll: true,
            onSuccess: () => {
                router.reload({ only: ['notifications', 'unreadNotificationCount'] });
            },
        });
    };

    const unreadCount = notifications.data.filter(n => !n.is_read).length;

    return (
        <AppLayout>
            <Head title="Notifications" />

            <div className="space-y-6">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-3xl font-bold tracking-tight">Notifications</h1>
                        <p className="text-muted-foreground">
                            View all your document notifications
                        </p>
                    </div>
                    {unreadCount > 0 && (
                        <Button onClick={markAllAsRead} variant="outline">
                            <Check className="mr-2 h-4 w-4" />
                            Mark all as read
                        </Button>
                    )}
                </div>

                <div className="space-y-4">
                    {notifications.data.length === 0 ? (
                        <Card>
                            <CardContent className="flex flex-col items-center justify-center py-12">
                                <Bell className="h-12 w-12 text-muted-foreground mb-4" />
                                <h3 className="text-lg font-semibold mb-2">No notifications</h3>
                                <p className="text-sm text-muted-foreground text-center">
                                    You don't have any notifications yet.
                                </p>
                            </CardContent>
                        </Card>
                    ) : (
                        notifications.data.map((notification) => (
                            <Card
                                key={notification.id}
                                className={!notification.is_read ? 'border-primary/50 bg-accent/50' : ''}
                            >
                                <CardHeader>
                                    <div className="flex items-start justify-between">
                                        <div className="flex-1">
                                            <div className="flex items-center gap-2">
                                                <CardTitle className="text-lg">
                                                    {notification.title}
                                                </CardTitle>
                                                {!notification.is_read && (
                                                    <div className="h-2 w-2 rounded-full bg-primary" />
                                                )}
                                            </div>
                                            <CardDescription className="mt-2">
                                                {notification.message}
                                            </CardDescription>
                                        </div>
                                        {!notification.is_read && (
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                onClick={() => markAsRead(notification.id)}
                                            >
                                                <Check className="h-4 w-4" />
                                            </Button>
                                        )}
                                    </div>
                                </CardHeader>
                                <CardContent>
                                    <div className="flex items-center justify-between">
                                        <div className="flex items-center gap-4 text-sm text-muted-foreground">
                                            <div className="flex items-center gap-2">
                                                <FileText className="h-4 w-4" />
                                                <Link
                                                    href={`/documents/${notification.document.id}`}
                                                    className="hover:underline font-medium"
                                                >
                                                    {notification.document.tracking_number}
                                                </Link>
                                            </div>
                                            <span>
                                                {new Date(notification.created_at).toLocaleString()}
                                            </span>
                                        </div>
                                    </div>
                                </CardContent>
                            </Card>
                        ))
                    )}
                </div>

                {notifications.last_page > 1 && (
                    <div className="flex items-center justify-center gap-2">
                        <Button
                            variant="outline"
                            disabled={notifications.current_page === 1}
                            onClick={() => router.get('/notifications', { page: notifications.current_page - 1 })}
                        >
                            Previous
                        </Button>
                        <span className="text-sm text-muted-foreground">
                            Page {notifications.current_page} of {notifications.last_page}
                        </span>
                        <Button
                            variant="outline"
                            disabled={notifications.current_page === notifications.last_page}
                            onClick={() => router.get('/notifications', { page: notifications.current_page + 1 })}
                        >
                            Next
                        </Button>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
