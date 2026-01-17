# Development Server Status

## ✅ **Servers Running**

### **Laravel Server**
- **URL**: `http://127.0.0.1:8000`
- **Status**: ✅ Running in background
- **Port**: 8000

### **Vite Dev Server**
- **Status**: ✅ Running in background  
- **Mode**: Development (hot reload enabled)
- **Port**: 5173 (default)

## 🔧 **Development Scripts**

### **Windows-Compatible Dev Script** (Updated)
```bash
composer run dev
```

**What it runs:**
- ✅ `php artisan serve` - Laravel development server
- ✅ `php artisan queue:listen` - Queue worker
- ✅ `npm run dev` - Vite development server
- ❌ `php artisan pail` - Skipped (requires pcntl, not available on Windows)

### **Full Dev Script** (Linux/Mac with pcntl)
```bash
composer run dev:full
```

**What it runs:**
- All of the above + Laravel Pail (log viewer)

## 🌐 **Access Application**

### **Main Application**
```
http://127.0.0.1:8000
```

### **Public Tracking**
```
http://127.0.0.1:8000/track/BAC-2026-000001
```

### **Login**
```
http://127.0.0.1:8000/login
```
- Email: `admin@example.com`
- Password: `password`

## 📋 **Quick Test**

1. **Open Browser**: Navigate to `http://127.0.0.1:8000`
2. **Test Public Tracking**: Go to `/track/BAC-2026-000001`
3. **Login**: Use credentials above
4. **View Documents**: Navigate to `/documents`

## 🎯 **What's Running**

- ✅ MySQL database (`bactrax`)
- ✅ Laravel server (port 8000)
- ✅ Vite dev server (port 5173)
- ✅ Queue worker (background)

**Everything is ready for testing!** 🚀
