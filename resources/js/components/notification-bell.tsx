import { Link, router, usePage } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { useEffect, useState } from 'react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuHeader,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { type SharedData } from '@/types';

interface Notification {
    id: number;
    type: string;
    title: string;
    message: string;
    is_read: boolean;
    created_at: string;
    document: {
        id: number;
        tracking_number: string;
        title: string;
    };
}

export function NotificationBell() {
    const page = usePage<SharedData>();
    const unreadCount = (page.props.unreadNotificationCount as number) || 0;
    const [notifications, setNotifications] = useState<Notification[]>([]);
    const [loading, setLoading] = useState(false);

    const fetchNotifications = async () => {
        setLoading(true);
        try {
            const response = await fetch('/notifications?per_page=10', {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });
            const data = await response.json();
            setNotifications(data.data || []);
        } catch (error) {
            console.error('Failed to fetch notifications:', error);
        } finally {
            setLoading(false);
        }
    };

    const markAsRead = async (notificationId: number) => {
        router.post(`/notifications/${notificationId}/mark-as-read`, {}, {
            preserveScroll: true,
            onSuccess: () => {
                // Update local state
                setNotifications(notifications.map(n => 
                    n.id === notificationId ? { ...n, is_read: true } : n
                ));
                // Reload page to update count
                router.reload({ only: ['unreadNotificationCount'], preserveScroll: true });
            },
        });
    };

    const markAllAsRead = async () => {
        router.post('/notifications/mark-all-as-read', {}, {
            preserveScroll: true,
            onSuccess: () => {
                // Update local state
                setNotifications(notifications.map(n => ({ ...n, is_read: true })));
                // Reload page to update count
                router.reload({ only: ['unreadNotificationCount'], preserveScroll: true });
            },
        });
    };

    return (
        <DropdownMenu onOpenChange={(open) => {
            if (open) {
                fetchNotifications();
            }
        }}>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    className="relative h-9 w-9"
                >
                    <Bell className="h-5 w-5" />
                    {unreadCount > 0 && (
                        <Badge
                            variant="destructive"
                            className="absolute -right-1 -top-1 h-5 w-5 rounded-full p-0 flex items-center justify-center text-xs"
                        >
                            {unreadCount > 99 ? '99+' : unreadCount}
                        </Badge>
                    )}
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-80">
                <DropdownMenuHeader className="flex items-center justify-between">
                    <span className="font-semibold">Notifications</span>
                    {unreadCount > 0 && (
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={markAllAsRead}
                            className="h-auto p-1 text-xs"
                        >
                            Mark all as read
                        </Button>
                    )}
                </DropdownMenuHeader>
                <div className="max-h-96 overflow-y-auto">
                    {loading ? (
                        <div className="p-4 text-center text-sm text-muted-foreground">
                            Loading...
                        </div>
                    ) : notifications.length === 0 ? (
                        <div className="p-4 text-center text-sm text-muted-foreground">
                            No notifications
                        </div>
                    ) : (
                        <div className="divide-y">
                            {notifications.map((notification) => (
                                <Link
                                    key={notification.id}
                                    href={`/documents/${notification.document.id}`}
                                    onClick={() => {
                                        if (!notification.is_read) {
                                            markAsRead(notification.id);
                                        }
                                    }}
                                    className={`block p-4 hover:bg-accent transition-colors ${
                                        !notification.is_read ? 'bg-accent/50' : ''
                                    }`}
                                >
                                    <div className="flex items-start justify-between">
                                        <div className="flex-1">
                                            <p className="text-sm font-medium">
                                                {notification.title}
                                            </p>
                                            <p className="text-xs text-muted-foreground mt-1">
                                                {notification.message}
                                            </p>
                                            <p className="text-xs text-muted-foreground mt-1">
                                                {new Date(notification.created_at).toLocaleString()}
                                            </p>
                                        </div>
                                        {!notification.is_read && (
                                            <div className="h-2 w-2 rounded-full bg-primary ml-2 mt-1" />
                                        )}
                                    </div>
                                </Link>
                            ))}
                        </div>
                    )}
                </div>
                <div className="border-t p-2 text-center">
                    <Link
                        href="/notifications"
                        className="text-sm text-primary hover:underline"
                    >
                        View all notifications
                    </Link>
                </div>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
