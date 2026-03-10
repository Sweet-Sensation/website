This Product Requirement Document (PRD) serves as the blueprint for development. It translates the high-level idea of "Sweet Sensation" into technical tasks for a developer.

---

# Product Requirement Document (PRD)

**Project Name:** Sweet Sensation
**Version:** 1.0
**Status:** Draft
**Target Audience:** Indian Home Bakers & Aspiring Cake Artists

# Note: make sure users (students) can not find video link (which is youtube links) in any way, also they will never know this is youtube video, they will think this is some other video platform
---

## 1. Project Overview

"Sweet Sensation" is a lightweight Learning Management System (LMS) designed to sell and host pre-recorded cake-making courses. The platform focuses on speed, simplicity, and ease of payment for Indian users using UPI/Cards via Razorpay.

### **Core Objectives**

* **Speed:** Must load fast on Indian mobile networks (Hostinger Shared Hosting constraint).
* **Simplicity:** Frictionless "Buy -> Watch" flow. No complex gamification or community features for MVP (Minimum Viable Product).
* **Cost-Effective:** Uses YouTube (Unlisted) for video hosting to keep costs zero.

---

## 2. Technical Stack

* **Frontend:** HTML5, Tailwind CSS (CDN or CLI build), Vanilla JavaScript (ES6+).
* **Backend:** Core PHP (No heavy frameworks like Laravel/Symfony to maintain performance on shared hosting).
* **Database:** MySQL.
* **Dependency Manager:** Composer (mainly for Razorpay SDK & Dotenv).
* **Infrastructure:** Hostinger Shared Hosting (Linux/Apache).
* **Payment Gateway:** Razorpay (Standard Checkout).
* **Video Hosting:** YouTube (Unlisted videos embedded).

---

## 3. User Roles & Permissions

### **A. Guest (Unregistered)**

* Can browse the landing page and course catalog.
* Can view course details (curriculum, price, instructor bio).
* Can register/login.

### **B. Student (Registered)**

* Can purchase courses via Razorpay.
* Can access "My Dashboard" to see enrolled courses.
* Can watch video lessons for purchased courses.
* Can download PDF recipes (assets).

### **C. Admin (Owner)**

* **Access:** Secure backend route (e.g., `/admin-login`).
* **Capabilities:**
* Create/Edit/Delete Courses.
* Manage Lessons (Add YouTube Links).
* View Transaction History (Sales Logs).



---

## 4. Functional Requirements

### **4.1. Authentication Module**

* **Registration:** Fields: Name, Email, Password, Phone (Optional - helpful for Razorpay).
* **Login:** Email + Password.
* **Security:** Passwords must be hashed using `password_hash()` (Bcrypt).
* **Session:** PHP Session based authentication.

### **4.2. Course Catalog & Sales Page**

* **Grid View:** Display course cards with Thumbnail, Title, Price (₹), and "Buy Now" button.
* **Course Detail Page:**
* Hero section with Course Title & Trailer (YouTube).
* "What you will learn" bullet points.
* Curriculum Accordion (List of lessons - locked icons for unpaid users).
* Sticky "Enroll Now" button for mobile users.



### **4.3. Payment Integration (Razorpay)**

* **Currency:** INR.
* **Flow:**
1. User clicks "Buy".
2. AJAX request to PHP backend to generate Razorpay `order_id`.
3. Razorpay Checkout Modal opens (supports UPI, Paytm, GPay, Card).
4. On success, Razorpay returns `payment_id` and `signature`.
5. **Verification:** Backend validates signature using Razorpay Secret.
6. **Action:** Insert record into `enrollments` table and redirect to Dashboard.



### **4.4. Learning Interface (The Player)**

* **Layout:** Sidebar (Lesson List) + Main Content (Video Player).
* **Video Player:** YouTube Iframe API.
* *Constraint:* Videos must be "Unlisted" on YouTube.
* *Security:* Use `rel=0` and `modestbranding=1` params. Overlay a transparent `div` to prevent easy "Right Click -> Save" (though not fool-proof).


* **Progression:** Simple visual checkmark next to watched lessons.

---

## 5. Database Schema (MySQL)

**Table: `users**`
| Column | Type | Notes |
| :--- | :--- | :--- |
| `id` | INT (PK) | Auto Increment |
| `name` | VARCHAR(100) | |
| `email` | VARCHAR(150) | Unique Index |
| `password` | VARCHAR(255) | Hashed |
| `role` | ENUM | 'student', 'admin' |
| `created_at` | TIMESTAMP | |

**Table: `courses**`
| Column | Type | Notes |
| :--- | :--- | :--- |
| `id` | INT (PK) | |
| `title` | VARCHAR(255) | |
| `slug` | VARCHAR(255) | SEO friendly URL |
| `price` | DECIMAL(10,2) | INR |
| `thumbnail` | VARCHAR(255) | Path to image |
| `description` | TEXT | HTML allowed |

**Table: `lessons**`
| Column | Type | Notes |
| :--- | :--- | :--- |
| `id` | INT (PK) | |
| `course_id` | INT (FK) | Links to `courses` |
| `title` | VARCHAR(255) | |
| `video_id` | VARCHAR(50) | YouTube Video ID (e.g. `dQw4w9WgXcQ`) |
| `order_num` | INT | Sorting order 1, 2, 3... |
| `is_preview` | BOOLEAN | 0=Locked, 1=Free to watch |

**Table: `transactions**`
| Column | Type | Notes |
| :--- | :--- | :--- |
| `id` | INT (PK) | |
| `user_id` | INT (FK) | |
| `course_id` | INT (FK) | |
| `rp_payment_id` | VARCHAR(100) | Razorpay Payment ID |
| `rp_order_id` | VARCHAR(100) | Razorpay Order ID |
| `amount` | DECIMAL(10,2) | |
| `status` | ENUM | 'success', 'failed' |
| `created_at` | TIMESTAMP | |

---

## 6. UI/UX Design Guidelines

**Theme:** "Sweet Sensation"

* **Primary Color:** `Rose-500` (#f43f5e) - For buttons and highlights.
* **Secondary Color:** `Amber-100` (#fef3c7) - Backgrounds (Creamy cake feel).
* **Text Color:** `Slate-800` - For readability.
* **Font:** 'Poppins' or 'Nunito' (Google Fonts) - Round, friendly, modern.

**Tailwind Component Examples:**

* **Buttons:** `bg-rose-500 hover:bg-rose-600 text-white font-bold py-2 px-4 rounded-full shadow-lg transition duration-300`
* **Cards:** `bg-white rounded-xl shadow-md overflow-hidden hover:shadow-xl transition`

---

## 7. Folder Structure (Hostinger Optimized)

To ensure security on shared hosting, we separate configuration from public access.

```text
/domains/sweetsensation.com/
├── private/                 <-- Non-accessible via browser
│   ├── .env                 (DB Creds, Razorpay Keys)
│   ├── vendor/              (Composer packages)
│   ├── src/
│   │   ├── Database.php     (PDO Connection)
│   │   ├── Auth.php         (Login Logic)
│   │   └── Payment.php      (Razorpay Logic)
│   └── templates/           (Header, Footer, Sidebar partials)
│
└── public_html/             <-- Web Root
    ├── assets/
    │   ├── css/ (tailwind output)
    │   ├── js/
    │   └── images/
    ├── index.php            (Landing)
    ├── course.php           (Details)
    ├── login.php
    ├── dashboard.php        (Protected)
    ├── watch.php            (Protected Player)
    └── api/
        └── create_order.php (Ajax endpoint)

```

---

## 8. Development Roadmap

**Phase 1: Setup (Day 1-2)**

* Install Hostinger SSL.
* Setup MySQL Database.
* Configure Composer & Tailwind.
* Create HTML Boilerplate.

**Phase 2: Core Features (Day 3-5)**

* Build Login/Register (Auth).
* Build Admin "Add Course" form (Basic).
* Display Courses on Homepage.

**Phase 3: Payments & Player (Day 6-8)**

* Integrate Razorpay Checkout.
* Build the `watch.php` logic (Check DB for enrollment -> Show/Hide Video).

**Phase 4: Testing & Launch (Day 9-10)**

* Test payments with Razorpay "Test Mode".
* Mobile responsiveness check.
* Upload to Hostinger.

---

## 9. Security Notes for Developer

1. **SQL Injection:** NEVER use direct variable insertion in SQL. ALWAYS use `PDO::prepare()` and `execute()`.
2. **XSS:** Sanitize all outputs using `htmlspecialchars()` before printing user data (names, reviews).
3. **Video Protection:** Since we use YouTube, we cannot fully prevent downloads (IDM can grab them). However, we must ensure the **URL** to the `watch.php` page is protected by a session check: `if (!isset($_SESSION['user_id'])) { redirect('login.php'); }`.

