# Installation Guide - Social Feed Backend

## Prerequisites

- PHP 8.3 or higher
- Composer
- PostgreSQL 14+
- Git

---

## Installation Steps

### 1. Clone or Navigate to Project
```bash
cd /home/eahiya/aziz/social-feed-backend
```

### 2. Install Dependencies
```bash
composer install
```

### 3. Environment Configuration
```bash
cp .env.example .env
```

Edit `.env` file and configure:
```env
APP_NAME="Social Feed API"
APP_URL=http://localhost:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=social_feed
DB_USERNAME=postgres
DB_PASSWORD=your_password_here
```

### 4. Generate Application Key
```bash
php artisan key:generate
```

### 5. Generate JWT Secret (Already done, but if needed)
```bash
php artisan jwt:secret
```

### 6. Create Database
```bash
# Login to PostgreSQL
sudo -u postgres psql

# Create database
CREATE DATABASE social_feed;

# Exit
\q
```

### 7. Run Migrations
```bash
php artisan migrate
```

This will create the following tables:
- `users` (with UUID primary key)
- `posts` (with UUID primary key)
- `likes` (polymorphic, with UUID primary key)
- `comments` (with nested replies support, UUID primary key)
- Supporting Laravel tables (sessions, password_reset_tokens, etc.)

### 8. Create Storage Link
```bash
php artisan storage:link
```

### 9. Seed Database (Optional - for testing)
```bash
php artisan db:seed
```

This will create:
- 10 test users
- 10 sample posts
- Multiple comments and replies
- Various likes on posts and comments

**Test Credentials:**
- Email: `john@example.com` / Password: `password123`
- Email: `jane@example.com` / Password: `password123`
- Email: `bob@example.com` / Password: `password123`

### 10. Start Development Server
```bash
php artisan serve
```

The API will be available at: `http://localhost:8000`

---

## Testing the API

### Quick Test with cURL

#### 1. Register a User
```bash
curl -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "first_name": "Test",
    "last_name": "User",
    "email": "test@test.com",
    "password": "password123",
    "password_confirmation": "password123"
  }'
```

#### 2. Login
```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "test@test.com",
    "password": "password123"
  }'
```

Copy the token from the response.

#### 3. Get Feed
```bash
curl -X GET http://localhost:8000/api/posts \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

#### 4. Create a Post
```bash
curl -X POST http://localhost:8000/api/posts \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -H "Content-Type: application/json" \
  -d '{
    "content_text": "My first post!",
    "visibility": "public"
  }'
```

---

## Project Structure

```
social-feed-backend/
├── app/
│   ├── DTO/                      # Data Transfer Objects
│   │   ├── Auth/
│   │   ├── Comment/
│   │   ├── Like/
│   │   └── Post/
│   ├── Http/
│   │   ├── Controllers/          # Thin controllers
│   │   │   ├── AuthController.php
│   │   │   ├── CommentController.php
│   │   │   ├── LikeController.php
│   │   │   └── PostController.php
│   │   ├── Requests/             # Form Request validators
│   │   │   ├── Auth/
│   │   │   ├── Comment/
│   │   │   ├── Like/
│   │   │   └── Post/
│   │   └── Resources/            # API Resources
│   │       ├── CommentResource.php
│   │       ├── FeedResource.php
│   │       ├── LikeResource.php
│   │       ├── PostResource.php
│   │       └── UserResource.php
│   ├── Models/                   # Eloquent Models
│   │   ├── Comment.php
│   │   ├── Like.php
│   │   ├── Post.php
│   │   └── User.php
│   ├── Policies/                 # Authorization policies
│   │   ├── CommentPolicy.php
│   │   └── PostPolicy.php
│   ├── Providers/
│   │   ├── AppServiceProvider.php
│   │   └── RepositoryServiceProvider.php
│   ├── Repositories/             # Repository pattern
│   │   ├── Eloquent/
│   │   │   ├── CommentRepository.php
│   │   │   ├── LikeRepository.php
│   │   │   ├── PostRepository.php
│   │   │   └── UserRepository.php
│   │   └── Interfaces/
│   │       ├── CommentRepositoryInterface.php
│   │       ├── LikeRepositoryInterface.php
│   │       ├── PostRepositoryInterface.php
│   │       └── UserRepositoryInterface.php
│   ├── Services/                 # Business logic
│   │   ├── AuthService.php
│   │   ├── CommentService.php
│   │   ├── FeedService.php
│   │   ├── LikeService.php
│   │   └── PostService.php
│   └── Traits/                   # Reusable traits
│       ├── ApiResponseTrait.php
│       └── UuidTrait.php
├── database/
│   ├── migrations/               # Database migrations
│   └── seeders/                  # Database seeders
├── routes/
│   └── api.php                   # API routes
├── storage/
│   └── app/
│       └── public/
│           └── posts/            # Uploaded images
├── API_DOCUMENTATION.md          # Complete API docs
├── INSTALLATION.md               # This file
└── README.md
```

---

## Architecture Patterns Used

### 1. Repository Pattern
Abstracts data access logic and provides a clean interface for data operations.

### 2. Service Layer
Contains business logic, keeping controllers thin and focused on HTTP concerns.

### 3. DTO (Data Transfer Objects)
Type-safe objects for transferring data between layers.

### 4. API Resources
Transform Eloquent models into JSON responses with custom formatting.

### 5. Form Requests
Validate incoming requests before they reach controllers.

### 6. Policies
Handle authorization logic separately from controllers.

---

## Performance Optimizations

1. **UUID Primary Keys** - Better for distributed systems and horizontal scaling
2. **Cursor Pagination** - Efficient for large datasets (millions of rows)
3. **Eager Loading** - Prevents N+1 query problems
4. **Database Indexes** - All foreign keys and frequently queried columns indexed
5. **Query Optimization** - Uses `withCount()`, `addSelect()` for computed columns
6. **Polymorphic Relationships** - Efficient likes system for posts/comments

---

## Security Features

1. **JWT Authentication** - Secure token-based auth
2. **Rate Limiting** - Prevents abuse (configured per endpoint)
3. **Input Validation** - All inputs validated via Form Requests
4. **Authorization Policies** - Fine-grained access control
5. **Password Hashing** - Bcrypt with 12 rounds
6. **File Upload Validation** - Type and size restrictions
7. **SQL Injection Prevention** - Eloquent ORM parameterization
8. **XSS Prevention** - Response sanitization

---

## Common Commands

```bash
# Clear all caches
php artisan optimize:clear

# Run migrations
php artisan migrate

# Rollback migrations
php artisan migrate:rollback

# Fresh migration with seed
php artisan migrate:fresh --seed

# List routes
php artisan route:list

# Generate IDE helper (optional)
composer require --dev barryvdh/laravel-ide-helper
php artisan ide-helper:generate
```

---

## Troubleshooting

### Database Connection Error
- Verify PostgreSQL is running: `sudo systemctl status postgresql`
- Check database credentials in `.env`
- Ensure database exists: `psql -U postgres -l`

### JWT Token Issues
- Regenerate JWT secret: `php artisan jwt:secret`
- Clear config cache: `php artisan config:clear`

### Storage Link Error
- If symlink exists, remove it: `rm public/storage`
- Recreate: `php artisan storage:link`

### Migration Errors
- Drop all tables and remigrate: `php artisan migrate:fresh`
- Check PostgreSQL user permissions

---

## Production Deployment Checklist

- [ ] Set `APP_ENV=production` in `.env`
- [ ] Set `APP_DEBUG=false` in `.env`
- [ ] Configure proper database credentials
- [ ] Setup Redis for caching and sessions
- [ ] Enable HTTPS
- [ ] Configure CORS properly
- [ ] Setup queue workers for background jobs
- [ ] Configure log rotation
- [ ] Setup monitoring (New Relic, Datadog, etc.)
- [ ] Enable database connection pooling
- [ ] Configure CDN for static assets
- [ ] Setup automated backups
- [ ] Configure firewall rules
- [ ] Setup SSL certificates
- [ ] Enable database query logging for monitoring

---

## Next Steps

1. Review `API_DOCUMENTATION.md` for complete API reference
2. Test all endpoints using Postman or cURL
3. Add additional features as needed
4. Setup CI/CD pipeline
5. Write automated tests (PHPUnit)
6. Setup monitoring and logging
7. Optimize for production

---

**Backend Successfully Implemented! 🚀**

Architecture: Clean Architecture + Repository Pattern + Service Layer
Database: PostgreSQL with UUID primary keys
Authentication: JWT
Performance: Optimized for 20-25M monthly users
Security: Industry-standard practices applied
