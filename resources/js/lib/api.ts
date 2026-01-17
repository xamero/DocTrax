import axios from 'axios';
import { router } from '@inertiajs/react';

// Create axios instance with base configuration
const api = axios.create({
    baseURL: '/api',
    headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
    },
    withCredentials: true, // Important for session-based auth
});

// Request interceptor for CSRF token
api.interceptors.request.use((config) => {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    if (token) {
        config.headers['X-CSRF-TOKEN'] = token;
    }
    return config;
});

// Response interceptor for error handling
api.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401) {
            // Redirect to login on unauthorized
            router.visit('/login');
        }
        return Promise.reject(error);
    }
);

// API Response type
export interface ApiResponse<T> {
    success: boolean;
    data: T;
    message?: string;
    error?: {
        code: string;
        message: string;
        errors?: Record<string, string[]>;
    };
}

// Document API
export const documentApi = {
    // List documents
    list: (params?: { status?: string; search?: string; page?: number; per_page?: number }) => {
        return api.get<ApiResponse<{
            documents: Document[];
            pagination: {
                current_page: number;
                last_page: number;
                per_page: number;
                total: number;
            };
        }>>('/documents', { params });
    },

    // Get document details
    get: (id: number) => {
        return api.get<ApiResponse<Document>>(`/documents/${id}`);
    },

    // Register new document
    register: (data: {
        title: string;
        description?: string;
        procurement_type: string;
        amount: number;
        route_id: number;
        origin_office_id?: number;
    }) => {
        return api.post<ApiResponse<Document>>('/documents', data);
    },

    // Receive document
    receive: (id: number) => {
        return api.post<ApiResponse<Document>>(`/documents/${id}/receive`);
    },

    // Take action on document
    action: (id: number, actionType: string, remarks?: string) => {
        return api.post<ApiResponse<Document>>(`/documents/${id}/action`, {
            action_type: actionType,
            remarks,
        });
    },

    // Forward document
    forward: (id: number, remarks?: string) => {
        return api.post<ApiResponse<Document>>(`/documents/${id}/forward`, { remarks });
    },

    // Return document
    return: (id: number, returnReason: string, remarks?: string) => {
        return api.post<ApiResponse<Document>>(`/documents/${id}/return`, {
            return_reason: returnReason,
            remarks,
        });
    },

    // Upload attachment
    uploadAttachment: (id: number, file: File, fileType: string, description?: string) => {
        const formData = new FormData();
        formData.append('file', file);
        formData.append('file_type', fileType);
        if (description) {
            formData.append('description', description);
        }
        return api.post<ApiResponse<DocumentAttachment>>(`/documents/${id}/attachments`, formData, {
            headers: {
                'Content-Type': 'multipart/form-data',
            },
        });
    },
};

// Public tracking API
export const trackingApi = {
    // Get document tracking info (public, no auth)
    track: (trackingNumber: string) => {
        return api.get<ApiResponse<PublicTrackingInfo>>(`/public/track/${trackingNumber}`);
    },
};

// Route API (admin only)
export const routeApi = {
    // List routes
    list: (params?: { is_active?: boolean; procurement_type?: string }) => {
        return api.get<ApiResponse<{ routes: Route[] }>>('/routes', { params });
    },

    // Get route details
    get: (id: number) => {
        return api.get<ApiResponse<Route>>(`/routes/${id}`);
    },

    // Create route
    create: (data: {
        code: string;
        name: string;
        description?: string;
        procurement_type?: string;
        min_amount?: number;
        max_amount?: number;
        offices: Array<{
            office_id: number;
            sequence: number;
            is_required?: boolean;
            estimated_days?: number;
        }>;
    }) => {
        return api.post<ApiResponse<Route>>('/routes', data);
    },

    // Update route
    update: (id: number, data: Partial<Route>) => {
        return api.put<ApiResponse<Route>>(`/routes/${id}`, data);
    },

    // Deactivate route
    deactivate: (id: number) => {
        return api.delete<ApiResponse<void>>(`/routes/${id}`);
    },
};

// Audit API
export const auditApi = {
    // Get document audit trail
    document: (id: number, params?: { action_type?: string; date_from?: string; date_to?: string }) => {
        return api.get<ApiResponse<DocumentAuditTrail>>(`/audit/documents/${id}`, { params });
    },

    // Get performance report
    performance: (params?: { office_id?: number; date_from?: string; date_to?: string }) => {
        return api.get<ApiResponse<PerformanceReport>>('/reports/performance', { params });
    },

    // Get bottleneck analysis
    bottlenecks: (params?: { date_from?: string; date_to?: string }) => {
        return api.get<ApiResponse<BottleneckReport>>('/reports/bottlenecks', { params });
    },
};

// Type definitions
export interface Document {
    id: number;
    tracking_number: string;
    title: string;
    description?: string;
    procurement_type: string;
    amount: number;
    status: string;
    route_id: number;
    origin_office_id: number;
    current_office_id?: number;
    registered_at: string;
    completed_at?: string;
    qr_code_path?: string;
    barcode_path?: string;
    current_office?: Office;
    origin_office?: Office;
    route?: Route;
    attachments?: DocumentAttachment[];
    movements?: DocumentMovement[];
}

export interface DocumentAttachment {
    id: number;
    file_name: string;
    original_name: string;
    file_size: number;
    file_type: string;
    download_url: string;
}

export interface DocumentMovement {
    id: number;
    from_office_id?: number;
    to_office_id: number;
    movement_type: string;
    moved_at: string;
    received_at?: string;
    elapsed_time_seconds?: number;
    from_office?: Office;
    to_office?: Office;
}

export interface Office {
    id: number;
    code: string;
    name: string;
    acronym: string;
}

export interface Route {
    id: number;
    code: string;
    name: string;
    description?: string;
    procurement_type?: string;
    min_amount?: number;
    max_amount?: number;
    is_active: boolean;
    offices?: Array<{
        id: number;
        office_id: number;
        sequence: number;
        is_required: boolean;
        office: Office;
    }>;
}

export interface PublicTrackingInfo {
    tracking_number: string;
    title: string;
    status: string;
    current_office?: Office;
    timeline: Array<{
        office: string;
        status: string;
        date: string;
        duration_hours?: number;
    }>;
    registered_at: string;
    last_updated: string;
}

export interface DocumentAuditTrail {
    document: {
        id: number;
        tracking_number: string;
    };
    logs: Array<{
        id: number;
        action_type: string;
        action_description: string;
        user?: {
            id: number;
            name: string;
        };
        office?: Office;
        created_at: string;
        elapsed_time_seconds?: number;
    }>;
    summary: {
        total_logs: number;
        total_duration_hours: number;
        offices_visited: number;
    };
}

export interface PerformanceReport {
    period: {
        from: string;
        to: string;
    };
    offices: Array<{
        office: Office;
        metrics: {
            documents_processed: number;
            avg_processing_hours: number;
            min_processing_hours: number;
            max_processing_hours: number;
            on_time_rate: number;
            return_rate: number;
        };
    }>;
    summary: {
        total_documents: number;
        avg_processing_hours: number;
    };
}

export interface BottleneckReport {
    period: {
        from: string;
        to: string;
    };
    bottlenecks: Array<{
        office: Office;
        avg_processing_hours: number;
        document_count: number;
    }>;
}

export default api;
