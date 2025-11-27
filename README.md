# Hiya - Social Feed Backend

A scalable social media feed backend API built with Laravel, featuring posts, comments, likes, and real-time feed optimization.

## Business Idea

Hiya is a social content sharing platform where users can:
- Share posts with text and images (public or private)
- Engage with content through comments and likes
- View a personalized feed showing public posts and their own private content
- Have threaded conversations with nested comment replies

## Core Features

### User Management
- JWT-based authentication (login, register, logout)
- Secure password hashing with bcrypt
- User profile management

### Posts
- Create posts with text and optional images (JPEG, PNG, GIF, WebP - max 5MB)
- Public/Private visibility control
- Edit and delete own posts

### Comments
- Comment on any post
- Nested replies (threaded conversations)
- Delete own comments

### Likes
- Like/unlike posts and comments
- View who liked content
- Polymorphic like system (single model handles both posts and comments)

### Feed
- Optimized cursor-based pagination
- Shows: all public posts + user's own private posts
- Eager loading to prevent N+1 queries

## Tech Stack

| Component | Technology |
|-----------|------------|
| Framework | Laravel 11 (PHP 8.2+) |
| Database | PostgreSQL (also supports MySQL, SQLite) |
| Auth | JWT (tymon/jwt-auth) |
| Cache | Redis / Database |
| Queue | Database / Redis / SQS |
| Storage | Local / AWS S3 |

## Architecture

```
┌─────────────────┐
│   Controllers   │  ← HTTP Request Handling
├─────────────────┤
│    Services     │  ← Business Logic
├─────────────────┤
│  Repositories   │  ← Data Access Layer
├─────────────────┤
│     Models      │  ← Eloquent ORM
└─────────────────┘
```

**Design Patterns Used:**
- Repository Pattern (interfaces + implementations)
- Service Layer Pattern
- DTO (Data Transfer Objects)
- Dependency Injection

## API Endpoints

### Authentication
| Method | Endpoint | Description | Rate Limit |
|--------|----------|-------------|------------|
| POST | `/api/auth/register` | Register new user | 3/min |
| POST | `/api/auth/login` | User login | 5/min |
| POST | `/api/auth/logout` | User logout | - |
| GET | `/api/auth/me` | Get current user | - |

### Posts
| Method | Endpoint | Description | Rate Limit |
|--------|----------|-------------|------------|
| GET | `/api/posts` | Get user's posts | - |
| POST | `/api/posts` | Create post | 10/min |
| GET | `/api/posts/{id}` | View single post | - |
| PUT | `/api/posts/{id}` | Update post | - |
| DELETE | `/api/posts/{id}` | Delete post | - |

### Feed
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/feed` | Get optimized feed (cursor pagination, max 50/page) |

### Comments
| Method | Endpoint | Description | Rate Limit |
|--------|----------|-------------|------------|
| GET | `/api/posts/{post}/comments` | Get post comments | - |
| POST | `/api/posts/{post}/comments` | Create comment | 20/min |
| POST | `/api/comments/{comment}/replies` | Reply to comment | 20/min |
| DELETE | `/api/comments/{id}` | Delete comment | - |

### Likes
| Method | Endpoint | Description | Rate Limit |
|--------|----------|-------------|------------|
| POST | `/api/posts/{post}/like` | Toggle post like | 30/min |
| GET | `/api/posts/{post}/likes` | Get post likers | - |
| POST | `/api/comments/{comment}/like` | Toggle comment like | 30/min |
| GET | `/api/comments/{comment}/likes` | Get comment likers | - |

## Scalability & User Capacity

### Current Architecture Can Handle

| Setup | Concurrent Users | Daily Active Users |
|-------|------------------|-------------------|
| Single Server (4 CPU, 8GB RAM) | ~500-1,000 | ~10,000-50,000 |
| With Redis Cache | ~2,000-5,000 | ~100,000-200,000 |
| Horizontal Scaling (Load Balanced) | ~10,000-50,000 | ~500,000-1,000,000+ |

### Scalability Features Built-In

1. **Cursor Pagination** - Efficient for millions of records (no offset performance issues)
2. **Database Indexing** - Strategic indexes on user_id, created_at, visibility, foreign keys
3. **Eager Loading** - Prevents N+1 query problems
4. **Rate Limiting** - Protects against abuse and manages server load
5. **UUID Primary Keys** - Ready for distributed databases
6. **Redis Support** - Cache and session storage for high performance
7. **Queue System** - Background job processing for heavy tasks
8. **S3 Storage** - Cloud-ready file storage

### Scaling Recommendations

**10K-50K Users:**
- Single server with Redis cache
- PostgreSQL with connection pooling

**50K-200K Users:**
- Add Redis for sessions and cache
- Database read replicas
- CDN for images

**200K-1M+ Users:**
- Horizontal scaling with load balancer
- Database sharding
- Dedicated queue workers
- Elasticsearch for feed optimization
- Kubernetes/Docker orchestration

## Installation

```bash
# Clone repository
git clone <repository-url>
cd backend

# Install dependencies
composer install

# Environment setup
cp .env.example .env
php artisan key:generate
php artisan jwt:secret

# Database setup
php artisan migrate

# Storage link for images
php artisan storage:link

# Run server
php artisan serve
```

## Environment Variables

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=hiya
DB_USERNAME=your_username
DB_PASSWORD=your_password

JWT_SECRET=your_jwt_secret
JWT_TTL=60

CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
```

## License

MIT License
