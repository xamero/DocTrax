# BAC Document Tracking System - Testing Guide

## 🌐 **Browser Testing Instructions**

### **Server Status**
✅ Laravel development server is running on `http://127.0.0.1:8000`

### **Test URLs**

#### **1. Home Page**
```
http://127.0.0.1:8000
```
- Should show welcome page or redirect to login

#### **2. Public Tracking Page** (No Login Required)
```
http://127.0.0.1:8000/track
```
- Should show public tracking search form
- Try entering a tracking number (e.g., `BAC-2024-000001` if you have documents)

#### **3. Document List** (Login Required)
```
http://127.0.0.1:8000/documents
```
- Requires authentication
- Will redirect to login if not authenticated

#### **4. Register Document** (Login Required)
```
http://127.0.0.1:8000/documents/create
```
- Requires authentication
- Form to register new documents

#### **5. API Endpoints** (Login Required)
```
http://127.0.0.1:8000/api/documents
http://127.0.0.1:8000/api/public/track/{tracking_number}
```

## 🧪 **Step-by-Step Testing**

### **Step 1: Test Public Tracking (No Login)**

1. Open browser and navigate to:
   ```
   http://127.0.0.1:8000/track
   ```

2. You should see:
   - ✅ Public tracking search form
   - ✅ "Track Your Document" empty state
   - ✅ Search input for tracking number

3. If you have documents, try entering a tracking number:
   ```
   BAC-2024-000001
   ```

### **Step 2: Create Test User and Document**

1. **Open Terminal and run:**
   ```bash
   php artisan tinker
   ```

2. **Create Super Admin User:**
   ```php
   \App\Models\User::create([
       'name' => 'Super Admin',
       'email' => 'admin@example.com',
       'password' => bcrypt('password'),
       'role' => 'super_admin',
       'is_active' => true,
   ]);
   ```

3. **Create Office User:**
   ```php
   $office = \App\Models\Office::where('code', 'BAC-SEC')->first();
   \App\Models\User::create([
       'name' => 'BAC User',
       'email' => 'bac@example.com',
       'password' => bcrypt('password'),
       'role' => 'office_user',
       'office_id' => $office->id,
       'is_active' => true,
   ]);
   ```

4. **Exit tinker:**
   ```php
   exit
   ```

### **Step 3: Test Document Registration**

1. **Login** at `http://127.0.0.1:8000/login`
   - Email: `admin@example.com`
   - Password: `password`

2. **Navigate to Document Registration:**
   ```
   http://127.0.0.1:8000/documents/create
   ```

3. **Fill out the form:**
   - Title: "Test Procurement Document"
   - Description: "Testing the BAC tracking system"
   - Procurement Type: "Competitive Bidding"
   - Amount: `500000`
   - Route: Select "Standard Procurement Route"

4. **Submit the form**
   - Should redirect to document detail page
   - Should show tracking number (e.g., `BAC-2024-000001`)
   - Should have QR code and barcode generated

### **Step 4: Test Document List**

1. **Navigate to:**
   ```
   http://127.0.0.1:8000/documents
   ```

2. **You should see:**
   - ✅ List of documents
   - ✅ Search functionality
   - ✅ Status badges
   - ✅ Pagination (if many documents)

### **Step 5: Test Document Detail**

1. **Click on any document from the list**

2. **You should see:**
   - ✅ Full document information
   - ✅ Current office
   - ✅ Status badge
   - ✅ Timeline/history
   - ✅ Action buttons (Receive, Forward, etc.)

### **Step 6: Test Document Actions**

1. **As Office User (bac@example.com):**
   - Login with office user credentials
   - Navigate to documents assigned to your office
   - Click "Receive Document" if status is "in_transit"
   - Take action (Review/Approve)
   - Forward to next office

2. **Test Public Tracking:**
   - Logout or use incognito mode
   - Navigate to: `http://127.0.0.1:8000/track/{tracking_number}`
   - Replace `{tracking_number}` with your document's tracking number
   - Should show document status and timeline
   - No login required

## 🔍 **API Testing with Browser**

### **Test Public Tracking API**

Open browser console and run:

```javascript
fetch('http://127.0.0.1:8000/api/public/track/BAC-2024-000001')
    .then(res => res.json())
    .then(data => console.log(data));
```

### **Test Document List API** (Requires Auth)

1. Login to the application first (to set session cookie)
2. Open browser console and run:

```javascript
fetch('http://127.0.0.1:8000/api/documents', {
    credentials: 'include'
})
.then(res => res.json())
.then(data => console.log(data));
```

## ✅ **Expected Results**

### **Public Tracking Page**
- ✅ Page loads without authentication
- ✅ Search form visible
- ✅ Empty state when no search performed
- ✅ Document info displayed when tracking number entered
- ✅ Timeline shows office progression

### **Document Registration**
- ✅ Form loads with route selection
- ✅ Validation works (required fields)
- ✅ Route preview shows office sequence
- ✅ Submission creates document
- ✅ Redirects to document detail page
- ✅ Tracking number generated automatically

### **Document List**
- ✅ Shows documents for authenticated user
- ✅ Office users see only their office's documents
- ✅ Super admin sees all documents
- ✅ Search functionality works
- ✅ Pagination works

### **Document Detail**
- ✅ Shows complete document information
- ✅ Timeline/history displays correctly
- ✅ Action buttons show/hide based on status
- ✅ Forms for actions work correctly

## 🐛 **Troubleshooting**

### **Page Not Loading**
- Check if server is running: `php artisan serve`
- Check browser console for errors
- Check Laravel logs: `storage/logs/laravel.log`

### **Authentication Issues**
- Clear browser cookies
- Check if user exists in database
- Verify user is active (`is_active = true`)

### **API Errors**
- Check API routes: `php artisan route:list`
- Verify authentication middleware
- Check browser network tab for error details

### **Missing Data**
- Run seeders: `php artisan db:seed`
- Create test users (see Step 2)
- Create test documents via registration form

## 📊 **Test Data Summary**

After running seeders and creating users:
- **Offices**: 4 offices (BAC-SEC, BUD-OFF, LEG-OFF, HEAD)
- **Routes**: 2 routes (Standard Procurement, Small Value)
- **Users**: Create via tinker (see Step 2)
- **Documents**: Create via registration form

---

**Happy Testing! 🚀**

**Server URL**: `http://127.0.0.1:8000`  
**Status**: ✅ Ready for testing
