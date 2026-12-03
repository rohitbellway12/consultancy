# REIAC Global – Agent & University Portal Implementation Plan

Is plan me **Agent Portal (Registration, Admin Approval, Login, Dashboard)**, **University Portal (Registration, Dedicated Login, Completed Students Directory)**, **Interactive Multi-Lingual Notification Dispatcher**, **Student Profile Enhancements**, aur **Bulk Student Import** ka complete Non-Technical & Technical blueprint hai.

---

## 📢 Part 1: Non-Technical Overview (Business & Client Explanation)

Ye system **REIAC Global** ke Agencies/Agents aur **Partner Universities** ke liye dedicated web portals banata hai, jisse complete international student recruitment, document verification, multi-lingual communication, aur administrative oversight ek centralized platform par chal sake.

### 1. Agent Account & Registration Flow (Admin Approval)
- **Registration**: Jab koi new Agent/Agency form bharega, unka account **"Pending Approval"** state me create hoga.
- **Login Restriction**: Agent tab tak login nahi kar sakta jab tak Admin use review karke **Approve** na kar de. Login karne par message dikhega: *"Your account is pending admin approval."*
- **Admin Approval Panel**: Admin Panel me ek naya section hoga jahan Admin pending agents ki list dekh kar **Approve / Reject / Suspend** kar sakta hai. Approve hone par Agent ko confirmation email milega.

### 2. Modern Agent Dashboard
- Agent login karne ke baad ek clean, attractive, aur fast dashboard dekhega.
- **Stats Counters**: Total Students, Active Applications, Under Review, aur Approved applications ke real-time numbers summary.
- **Quick Controls**: Student search, status filter, and quick action buttons.

### 3. Student Management (Dedicated Records)
- Agent apne students ko add aur view kar sakta hai. Har student record dedicated taur par us Agent se linked hoga.
- **Korean Address Section**: Application create/edit karte waqt Agent Korean Address, City, Postal Code, aur Contact Number fill kar sakta hai. Finalize hone tak ye editable rahega.
- **University Field**: University name table me dikhega par ye field **View-Only** (read-only) rahega Agent ke liye. Administrative actions Admin dwara honge.

### 4. Mandatory Document Upload System (Popup Modal Checklist)
- Single direct file upload ki jagah, **Upload Documents** par click karte hi ek **Checklist Popup Modal** khulega.
- Checklist me mandatory documents honge:
  - `✓ Passport`
  - `✓ Academic Transcript`
  - `✓ IELTS / PTE Result`
  - `✓ Financial Statement`
  - `✓ Passport Size Photo`
  - `✓ Offer Letter (If required)`
- Har document ka live upload status (Pending / Uploaded / Verified / Rejected) dikhega. System tab tak full application submit nahi karne dega jab tak saare mandatory documents upload na ho jayein.

### 5. Document Removal Request Workflow (No Direct Delete)
- Agent direct document delete nahi kar sakta.
- **"Delete" button ki jagah "Request Removal"** button hoga.
- Click karne par reason popup khulega. Agent ko removal ka reason likhna hoga.
- Submit karne par Admin ko instantly email notification aur in-app alert chala jayega.
- Admin review karega aur **Approve / Reject** karega. Approve hone par hi document remove hoga aur Agent ko alert milega.

### 6. Admin Email Alert System (Site Settings Configured Email)
- Agent ki taraf se hone wali har important activity par Admin ko automated email notification jayegi (`SiteSetting` me configured email par, e.g., `application_recipient_email`):
  1. Student Created
  2. Student Updated
  3. Document Uploaded
  4. Address Updated
  5. Removal Requested
  6. Profile Updated
  7. Application Update

### 7. Activity Audit Log
- Agent ki har activity (Student add/edit, Document upload, Address update, Removal request) system me time, IP address, aur details ke saath log (record) hogi, jise Admin complete audit log me dekh sakta hai.

---

### 8. Dedicated University Portal & Registration Flow
- **Admin University Registration**: Admin panel me ek naya module hoga (`/admin/universities`) jahan se Admin new University create/register karega.
- **Registration Fields**:
  1. `University Name`
  2. `University Code` (e.g. UNV-001)
  3. `Unique Code` (University ka unique identifier)
  4. `Official Email`
  5. `Phone Number`
  6. `Password & Confirm Password` (Admin dwara set kiya gaya secure credential)
- **Dedicated University Login**: Universities ke liye dedicated login portal hoga (`/university/login`), jahan se authorized university representative login karega.
- **University Dashboard**: University ko apna personalized dashboard dikhega jahan unhe assigned students ka summary, alerts, aur quick actions milenge.

### 9. University Assigned Students Directory (Completed Only)
- **Strict Data Privacy**: University ko **sirf aur sirf wahi students** dikhenge jo Admin ne us particular University ko **assign** kiye hain.
- **Completed Status Filter**: University portal par sirf wahi students aayenge jinki application aur documents **"Completed"** status me hain.
- **Batch Selection (Checkboxes)**: Har student row par checkbox aur table top par "Select All" checkbox hoga, jisse single, multiple, ya sabhi students ko select karke actions liye ja sakein.

### 10. Smart Student Notification Dispatcher with 5-Language Translation
University portal me ek interactive dispatch tool hoga jo University aur Student ke beech official communications ko handle karega:
- **Header:** `Notify Students`
- **Document / Notification Title:** Input field jisme default value `"Official Notice & Documents"` hogi (customizable).
- **Email Message / Body Content (Rich Text Editor):** CKEditor toolbar ke sath rich-text input (headings, bold, lists, links) taaki clear instructions likhi ja sakein.
- **5-Language Smart Translation (Google Translate Integration):**
  - Message ko compose karne ke baad sender ek click me ise **5 regional languages** me translate kar sakta hai taaki international students apni native bhasha me samajh sakein:
    1. 🇬🇧 **English**
    2. 🇳🇵 **Nepali**
    3. 🇰🇷 **Korean**
    4. 🇧🇩 **Bengali (Bangladeshi)**
    5. 🇱🇰 **Sinhala / Tamil (Sri Lankan)**
- **Attach File (Optional):** Notice, guidelines, ya admission material attach karne ke liye file upload input (PDF, DOCX, JPG - Max 10MB).
- **Select Students:** Checkboxes ke through specific students ya all assigned students ko target karne ki suvidha.
- **Action Button:** `Send / Update Student Notification`
- **Branded Email Template Footer:** Har sent email ke bottom par official branding hogi: **Sent via REIAC Global on behalf of [University Name]**.

### 11. Admin-to-University Real-Time Alerts
- Admin Panel me option hoga jahan se Admin direct kisi specific University ya sabhi Universities ko alerts/notices bhej sake.
- Ye alert University ke Dashboard par instant notification badge aur banner ke roop me show hoga.

### 12. Student Profile Enhancements (Admin Edit Page)
Student ke edit page (`/admin/students/{id}/edit`) par Admin ke liye 2 nayi administrative fields add hongi:
1. **Korean Level Language:** Student ka Korean language proficiency standard (e.g. TOPIK Level 1 to 6 ya course status).
2. **Interview / Meeting Mode:** Interview details record karne ke liye dropdown + custom input (e.g. Online Meeting, In-person, Interview Scheduled notes).

### 13. Bulk Student Import Tool (Excel / CSV)
- Admin panel me **"Import Students"** tool provide kiya jayega.
- Ek standard downloadable sample template hoga (Excel/CSV).
- File upload karte hi single click me batch students create aur validate ho jayenge.

---

## 🛠️ Part 2: Technical Architecture & Implementation Blueprint

```mermaid
graph TD
    subgraph Roles & Auth
        AgentUser[Agent User] -->|Register & Login| AgentGuard[Agent Guard /agent]
        UniUser[University User] -->|Admin Created Login| UniGuard[University Guard /university]
        AdminUser[Admin User] -->|2FA Login| AdminGuard[Admin Guard /admin]
    end

    subgraph Data Management
        AgentGuard -->|Add Student + Korean Address| StudentsDB[(students table)]
        AgentGuard -->|Mandatory Upload Checklist| DocsDB[(student_documents table)]
        AdminGuard -->|Assign University & Status Completed| StudentsDB
        AdminGuard -->|Add Korean Level & Interview Mode| StudentsDB
        AdminGuard -->|Bulk Excel Import| StudentsDB
    end

    subgraph University Operations
        UniGuard -->|View Assigned & Completed Students| StudentsDB
        UniGuard -->|Compose Notice + 5-Lang Translate| TranslateAPI[Google Translate Engine]
        TranslateAPI --> Dispatcher[Batch Email Dispatcher]
        Dispatcher -->|Send with Branded Footer| StudentMail[Student Email Inbox]
    end

    subgraph Admin Alerts & Audit
        AdminGuard -->|Send University Notice| UniNotifDB[(university_notifications table)]
        UniNotifDB --> UniGuard
        StudentsDB --> AuditLogs[(activity_logs table)]
        DocsDB --> AuditLogs
        AuditLogs --> MailService[Laravel Mailer]
        MailService -->|SiteSetting Email| ConfiguredAdminEmail[application_recipient_email]
    end
```

---

## Technical Specifications & Schema Changes

### 1. Database Migrations & Models

#### Migration 1: `create_agents_table`
```sql
CREATE TABLE agents (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    agency_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(50) NULL,
    country VARCHAR(100) NULL,
    address TEXT NULL,
    status ENUM('pending', 'active', 'suspended') DEFAULT 'pending',
    remember_token VARCHAR(100) NULL,
    email_verified_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);
```

#### Migration 2: `create_universities_table`
```sql
CREATE TABLE universities (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    university_code VARCHAR(100) UNIQUE NOT NULL,
    unique_code VARCHAR(100) UNIQUE NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    phone VARCHAR(50) NULL,
    password VARCHAR(255) NOT NULL,
    country VARCHAR(100) DEFAULT 'South Korea',
    address TEXT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);
```

#### Migration 3: `update_students_table`
```sql
-- Existing students table extended with University FK and Admin Edit fields:
ALTER TABLE students 
ADD COLUMN university_id BIGINT NULL AFTER agent_id,
ADD COLUMN korean_language_level VARCHAR(100) NULL AFTER korean_contact_number,
ADD COLUMN interview_mode VARCHAR(100) NULL AFTER korean_language_level,
ADD COLUMN interview_notes TEXT NULL AFTER interview_mode,
ADD CONSTRAINT fk_students_university FOREIGN KEY (university_id) REFERENCES universities(id) ON DELETE SET NULL;
```

#### Migration 4: `create_university_notifications_table`
```sql
CREATE TABLE university_notifications (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    university_id BIGINT NULL, -- NULL means broadcast to all universities
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    attachment_path VARCHAR(500) NULL,
    is_read BOOLEAN DEFAULT 0,
    created_by BIGINT NULL, -- Admin ID
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    CONSTRAINT fk_uninotif_university FOREIGN KEY (university_id) REFERENCES universities(id) ON DELETE CASCADE
);
```

---

## Detailed Component Blueprint

### Component 1: University Portal & Authentication
- **Guard Configuration**: Register `university` guard (`session` driver) in `config/auth.php` and `University` model implementing `Authenticatable`.
- **`Admin\AdminUniversityController.php`**:
  - `index()`: List universities, search by name/code, toggle active status.
  - `store()`: Validate Name, University Code, Unique Code, Email, Phone, Password. Creates university.
  - `update()`: Edit details, reset password.
- **`University\UniversityAuthController.php`**:
  - `showLogin()`: Branded login screen (`/university/login`).
  - `login()`: Validates Email / Code & Password. Verifies `status === 'active'`.
  - `logout()`: Clears university session.

---

### Component 2: University Student Directory View
- **`University\UniversityStudentController.php`**:
  - Query:
    ```php
    $students = Student::where('university_id', auth('university')->id())
        ->where('status', 'completed')
        ->with(['agent', 'documents'])
        ->paginate(20);
    ```
  - Displays student photo, full name, passport, agent name, completed documents, Korean address, Korean language level, and interview status.
  - Multi-select checkboxes on each row with "Select All" toggle.

---

### Component 3: Interactive Multi-Lingual Dispatcher & Google Translate Service
- **Layout & Form**:
  - Reusable card matching REIAC UI design:
    - Title Input (Default: `"Official Notice & Documents"`).
    - CKEditor Rich-Text textarea.
    - **Language Selector Bar**: Tabs/Dropdown for 🇬🇧 English, 🇳🇵 Nepali, 🇰🇷 Korean, 🇧🇩 Bengali, 🇱🇰 Sinhala.
    - **Google Translate Action**: AJAX endpoint `/university/translate` calling Google Translation API / Sticho client to instantly translate editor content into the selected student language.
    - File upload attachment input.
    - Target recipient selector (Selected Student IDs or All Assigned).
    - Submit button: `Send / Update Student Notification`.
- **Mail Class**: `UniversityStudentNotificationMail.php`
  - Accepts subject title, custom body, optional attachment, and University model.
  - Renders email template with header and footer:
    *"This official notification was dispatched via REIAC Global on behalf of [University Name]."*

---

### Component 4: Admin Student Edit Page Extensions
- **View**: `resources/views/pages/admin/students/edit.blade.php`
- **Fields Added**:
  1. `Korean Language Level`: Dropdown/text input (Options: TOPIK I Level 1, TOPIK I Level 2, TOPIK II Level 3-6, Beginner / In-progress, None).
  2. `Interview / Meeting Mode`: Dropdown (Options: Online Google Meet, Zoom, Offline / In-person, Not Required, Other) + custom note input.
- **Controller**: `Admin\StudentController@update` updates these attributes in the database.

---

### Component 5: Bulk Student Import Tool
- **Route**: `GET /admin/students/import` & `POST /admin/students/import`
- **Controller**: `Admin\StudentImportController.php`
- **Functionality**:
  - Download Sample Template: `GET /admin/students/import-sample` (Generates pre-formatted `.xlsx` / `.csv` with required columns).
  - Validation: Validates first name, last name, email, phone, passport, agent email/ID, and addresses.
  - Fast batch insert using Eloquent transactions with detailed error reporting on failed rows.

---

## 🔒 Permissions Matrix (Enforced in Middleware & Controllers)

| Feature | Agent | University | Admin | Implementation Control |
| :--- | :---: | :---: | :---: | :--- |
| **Portal Login** | `/agent/login` | `/university/login` | `/admin/login` (2FA) | Separate session guards |
| **View Students** | Own agency students | Only assigned + completed students | All system students | Controller query scoping |
| **Assign University** | ❌ Read-only | ❌ No access | ✅ Full control | Admin assigns `university_id` |
| **Edit Korean Level / Interview** | ❌ | ❌ | ✅ Full control | Added to Admin Student Edit |
| **Upload Documents** | ✅ (Mandatory modal) | ❌ Read-only | ✅ (Full + Offer Letter) | Role-restricted endpoints |
| **Request Doc Removal** | ✅ (Workflow) | ❌ | ✅ (Approve / Reject) | `AdminDocumentRemovalController` |
| **Notify Students (Email)** | ❌ | ✅ (Assigned students) | ✅ (All students) | Multi-lingual dispatcher |
| **5-Language Translation** | ❌ | ✅ Integrated | ✅ Integrated | Translation API bridge |
| **Broadcast University Alerts** | ❌ | ❌ (Receives only) | ✅ Full control | Admin University Alerts |
| **Bulk Student Excel Import** | ❌ | ❌ | ✅ Full control | Admin Import Controller |

---

## 🧪 Verification & Testing Plan

### 1. University Account & Authentication Test
- In Admin panel, create new University with Code `KU-001`, Email `korea.uni@test.com`, Password `password123`.
- Visit `/university/login`, verify login fails with wrong password and succeeds with correct credentials.
- Verify dashboard opens with correct university branding and empty states.

### 2. Assigned & Completed Students Visibility Test
- Create Student A (assigned to `KU-001`, status `completed`).
- Create Student B (assigned to `KU-001`, status `under_review`).
- Create Student C (assigned to different university, status `completed`).
- Log in as `KU-001` $\rightarrow$ verify **only Student A** appears in the directory.

### 3. Multi-Lingual Translation & Email Dispatch Test
- Select Student A via checkbox.
- Set title `"Orientation Schedule"`.
- Type message in English and click Translate to Korean $\rightarrow$ verify translated text preview.
- Attach a PDF file and click `Send / Update Student Notification`.
- Verify student receives email with attachment and footer: *"Sent via REIAC Global on behalf of [University Name]"*.

### 4. Admin Edit Fields Test
- Open `/admin/students/{id}/edit`.
- Update `Korean Language Level` to `TOPIK Level 3` and `Interview Mode` to `Online Google Meet`.
- Save and verify persistence in database and display in student detail view.

### 5. Bulk Student Excel Import Test
- Download sample Excel template from `/admin/students/import`.
- Fill 5 mock student rows and upload.
- Verify 5 student records are created, linked to respective agents, and visible in Admin directory.
