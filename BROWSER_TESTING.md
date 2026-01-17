# 🌐 Browser Testing Guide - Quick Start

## ✅ **Server Status**
- ✅ Laravel server running on `http://127.0.0.1:8000`
- ✅ Test data created successfully
- ✅ Test document: `BAC-2026-000001`
- ✅ Test users ready

## 🚀 **Quick Test Checklist**

### **Test 1: Public Tracking (No Login Required)**
**URL:** `http://127.0.0.1:8000/track/BAC-2026-000001`

**What to check:**
- [ ] Page loads without requiring login
- [ ] Shows document title: "Test Procurement Document"
- [ ] Shows tracking number: "BAC-2026-000001"
- [ ] Shows status badge
- [ ] Shows current office: "Budget Office"
- [ ] Shows timeline/history
- [ ] Timeline shows office progression

**Expected Result:** ✅ Public tracking page displays document information

---

### **Test 2: Login**
**URL:** `http://127.0.0.1:8000/login`

**Credentials:**
- Email: `admin@example.com`
- Password: `password`

**What to check:**
- [ ] Login form loads
- [ ] Can login successfully
- [ ] Redirects to dashboard after login

**Expected Result:** ✅ Login successful, redirected to dashboard

---

### **Test 3: Document List**
**URL:** `http://127.0.0.1:8000/documents`

**What to check:**
- [ ] Shows list of documents (should see test document)
- [ ] Test document "BAC-2026-000001" is visible
- [ ] Status badge shows "in_transit"
- [ ] Shows "Register Document" button
- [ ] Search box works (try searching "Test")
- [ ] Can click on document to view details

**Expected Result:** ✅ Document list displays correctly with test document

---

### **Test 4: Document Detail**
**URL:** `http://127.0.0.1:8000/documents/1` (or click from list)

**What to check:**
- [ ] Shows full document information
- [ ] Tracking number displayed: "BAC-2026-000001"
- [ ] Title: "Test Procurement Document"
- [ ] Amount: "₱500,000.00"
- [ ] Status: "in_transit"
- [ ] Current Office: "Budget Office"
- [ ] Timeline/history section visible
- [ ] Action buttons visible (based on status)

**Expected Result:** ✅ Document detail page shows all information correctly

---

### **Test 5: Document Registration**
**URL:** `http://127.0.0.1:8000/documents/create`

**What to check:**
- [ ] Registration form loads
- [ ] All required fields present
- [ ] Route dropdown shows routes
- [ ] Can select "Standard Procurement Route"
- [ ] Route preview shows office sequence (1, 2, 3...)
- [ ] Can fill out form:
  - Title: "New Test Document"
  - Procurement Type: "Competitive Bidding"
  - Amount: "600000"
  - Route: Select any route
- [ ] Form submission works
- [ ] Redirects to document detail after submission
- [ ] New tracking number generated (BAC-2026-000002)

**Expected Result:** ✅ Can register new document successfully

---

### **Test 6: Document Actions (as Budget Office User)**

**First, logout and login as office user:**
- Email: `budget@example.com`
- Password: `password`

**Then:**
1. **Navigate to documents list**
2. **Open test document** (BAC-2026-000001)
3. **Click "Receive Document"**
   - [ ] Status changes to "received"
   - [ ] Button changes/disappears
4. **Click "Take Action"**
   - [ ] Dialog opens
   - [ ] Can select action type (reviewed, approved, on_hold)
   - [ ] Can add remarks
   - [ ] Submit works
5. **After approving, click "Forward to Next Office"**
   - [ ] Document forwards to next office
   - [ ] Status changes appropriately

**Expected Result:** ✅ Document workflow functions correctly

---

### **Test 7: Office Access Control**

**Test as different users:**
1. **Login as BAC User:** `bac@example.com` / `password`
   - [ ] Can see documents assigned to BAC Secretariat
   - [ ] Cannot see documents at other offices (when status is current office)

2. **Login as Super Admin:** `admin@example.com` / `password`
   - [ ] Can see all documents
   - [ ] Has admin privileges

**Expected Result:** ✅ Office-level access control works correctly

---

## 🔍 **Browser Console Checks**

Open browser Developer Tools (F12) and check:

### **Console Tab:**
- [ ] No JavaScript errors
- [ ] No 404 errors for assets

### **Network Tab:**
- [ ] API calls succeed (200 status)
- [ ] Page loads without errors
- [ ] Assets load correctly (CSS, JS)

### **Application Tab:**
- [ ] Cookies set correctly (session)
- [ ] Local storage (if used)

---

## 🎯 **Success Criteria**

All tests pass if:
- ✅ Public tracking works without login
- ✅ Login/authentication works
- ✅ Document list displays correctly
- ✅ Document detail shows all information
- ✅ Can register new documents
- ✅ Document actions work (receive, forward, approve)
- ✅ Office access control enforces restrictions
- ✅ No JavaScript errors in console
- ✅ All API calls succeed

---

## 🐛 **Common Issues & Fixes**

### **Issue: Page not loading**
**Fix:** Check if server is running
```bash
php artisan serve
```

### **Issue: 404 errors**
**Fix:** Clear route cache
```bash
php artisan route:clear
php artisan config:clear
```

### **Issue: Authentication not working**
**Fix:** Clear session and cookies, then re-login

### **Issue: Documents not showing**
**Fix:** Verify test data exists
```bash
php create_test_data.php
```

---

## 📊 **Test Results**

After testing, mark completed items:

- [ ] Test 1: Public Tracking
- [ ] Test 2: Login
- [ ] Test 3: Document List
- [ ] Test 4: Document Detail
- [ ] Test 5: Document Registration
- [ ] Test 6: Document Actions
- [ ] Test 7: Office Access Control

**Overall Status:** ⬜ Pass / ⬜ Fail

---

**🌐 Application URL:** `http://127.0.0.1:8000`  
**📝 Test Document:** `BAC-2026-000001`  
**🔐 Test Users:** See TESTING_GUIDE.md

**Happy Testing! 🚀**
