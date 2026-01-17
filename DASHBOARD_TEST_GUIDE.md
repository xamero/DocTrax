# Dashboard Testing Guide

## ✅ **Dashboard Enhanced and Ready for Testing**

### **What Was Updated**

1. **Dashboard Route** (`routes/web.php`)
   - Added statistics gathering for authenticated users
   - Filters by office for office users
   - Includes recent documents and office-specific metrics

2. **Dashboard Component** (`resources/js/pages/dashboard.tsx`)
   - Replaced placeholder patterns with real BAC statistics
   - Added stat cards showing:
     - Total Documents
     - At My Office (for office users)
     - Pending
     - In Transit
     - Completed
     - Returned
   - Added Recent Documents list with links to detail pages
   - Quick actions: "Register Document" and "View All"

## 🌐 **Accessing the Dashboard**

### **1. Login First**
Navigate to: `http://127.0.0.1:8000/login`

**Test Credentials:**
- **Super Admin**: `admin@example.com` / `password`
- **BAC User**: `bac@example.com` / `password`
- **Budget User**: `budget@example.com` / `password`

### **2. Dashboard URL**
After login, navigate to: `http://127.0.0.1:8000/dashboard`

Or click the "Dashboard" link in the sidebar/navigation.

## 📊 **Dashboard Features**

### **Statistics Cards**

The dashboard displays 5-6 stat cards depending on user role:

1. **Total Documents** (Blue)
   - All documents in the system (filtered by office for office users)

2. **At My Office** (Indigo) - Office Users Only
   - Documents currently at the user's office awaiting processing

3. **Pending** (Yellow)
   - Documents awaiting processing

4. **In Transit** (Purple)
   - Documents currently being routed between offices

5. **Completed** (Green)
   - Successfully processed documents

6. **Returned** (Red)
   - Documents returned for revision

### **Recent Documents Section**

- Shows the 5 most recently registered documents
- Each document card displays:
  - Tracking number (e.g., "BAC-2026-000001")
  - Status badge with color coding
  - Document title
  - Route name
  - Current office acronym
- Click any document to view details
- "View All" button links to full document list

### **Quick Actions**

- **Register Document** button (top right)
  - Links to `/documents/create`
  - Opens document registration form

## 🧪 **Testing Checklist**

### **1. Login and Access**
- [ ] Login with admin credentials
- [ ] Dashboard loads without errors
- [ ] Statistics display correctly
- [ ] User office information shows (if office user)

### **2. Statistics Verification**
- [ ] Total documents count matches actual documents
- [ ] Status counts are accurate
- [ ] Office users see "At My Office" card
- [ ] Super admins see all documents

### **3. Recent Documents**
- [ ] Recent documents list displays
- [ ] Document cards are clickable
- [ ] Status badges show correct colors
- [ ] Empty state shows when no documents exist

### **4. Navigation**
- [ ] "Register Document" button works
- [ ] "View All" button links to document list
- [ ] Clicking a document opens detail page
- [ ] Sidebar navigation works

### **5. Office User Testing**
- [ ] Login as office user (e.g., `bac@example.com`)
- [ ] Dashboard shows only office-relevant documents
- [ ] "At My Office" card displays correct count
- [ ] Recent documents filtered by office access

### **6. Super Admin Testing**
- [ ] Login as super admin (`admin@example.com`)
- [ ] Dashboard shows all documents across all offices
- [ ] No "At My Office" card (only office users see this)
- [ ] Can view documents from all offices

## 🎯 **Expected Behavior**

### **Super Admin View**
- **Total Documents**: 1 (test document)
- **Pending**: 0 (test document is in_transit)
- **In Transit**: 1 (test document)
- **Completed**: 0
- **Returned**: 0
- **Recent Documents**: Shows "BAC-2026-000001"

### **Office User View**
- **Total Documents**: Filtered by office
- **At My Office**: Documents at user's office
- **Pending**: Office-filtered pending documents
- **Recent Documents**: Office-filtered recent documents

## 🔧 **Troubleshooting**

### **Dashboard Shows "No documents yet"**
- Check if test data was created: `php create_test_data.php`
- Verify database has documents: Check `documents` table

### **Statistics Show 0**
- Verify user has access to documents
- Check if documents exist in database
- For office users, verify `office_id` is set correctly

### **"At My Office" Card Not Showing**
- This card only appears for office users (not super admins)
- Verify user has `role = 'office_user'` and `office_id` is set

### **Recent Documents Empty**
- Check if documents exist in the database
- Verify user has access permissions
- Check office filtering is correct

## 📋 **Next Steps After Testing**

1. **Create More Test Data**:
   ```bash
   php create_test_data.php
   ```

2. **Register New Document**:
   - Click "Register Document" button
   - Fill out the form
   - Submit and verify it appears in dashboard

3. **Test Document Actions**:
   - View document detail
   - Forward document to next office
   - Receive document at office
   - Complete document workflow

---

**Status**: ✅ **Dashboard Ready for Testing**

**URL**: `http://127.0.0.1:8000/dashboard`  
**Required**: Authentication (login first)
