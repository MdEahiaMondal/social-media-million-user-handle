# Best Practices Guide
## Production-Grade Laravel Social Feed Backend

This document outlines the best practices followed in this project and recommendations for maintaining high-quality, scalable code.

---

## 🏗️ Architecture & Design Patterns

### 1. Clean Architecture

**Implemented:** ✅

The project follows clean architecture principles with clear separation of concerns:

```
┌─────────────────────────────────────────┐
│           Controllers (HTTP Layer)       │  ← Thin, only HTTP concerns
├─────────────────────────────────────────┤
│           Services (Business Logic)      │  ← Core business logic
├─────────────────────────────────────────┤
│           Repositories (Data Access)     │  ← Database abstraction
├─────────────────────────────────────────┤
│           Models (Entities)              │  ← Data models
└─────────────────────────────────────────┘
```

**Benefits:**
- Testability: Easy to unit test each layer
- Maintainability: Changes are isolated
- Scalability: Easy to swap implementations

**Example:**
```php
// Controller (thin)
public function store(StorePostRequest $request)
{
    $dto = CreatePostDTO::fromRequest($request->validated(), auth()->id());
    $post = $this->postService->createPost($dto, $request->file('content_image'));
    return $this->successResponse(new PostResource($post));
}

// Service (business logic)
public function createPost(CreatePostDTO $dto, ?UploadedFile $image = null): Post
{
    if ($image) {
        $dto->content_image = $this->uploadImage($image);
    }
    return $this->postRepository->create($dto->toArray());
}
```

---

### 2. Repository Pattern

**Why:** Abstracts data access logic, making it easy to change data sources without affecting business logic.

**Implementation:**
```php
// Interface
interface PostRepositoryInterface
{
    public function find(string $id): ?Post;
    public function create(array $data): Post;
}

// Implementation
class PostRepository implements PostRepositoryInterface
{
    public function find(string $id): ?Post
    {
        return Post::with(['user', 'likes'])->find($id);
    }
}

// Binding (RepositoryServiceProvider)
$this->app->bind(PostRepositoryInterface::class, PostRepository::class);

// Usage (Service)
public function __construct(protected PostRepositoryInterface $postRepository) {}
```

**Benefits:**
- Easy to swap database or add caching
- Centralized query logic
- Testable with mock repositories

---

### 3. Service Layer Pattern

**Why:** Encapsulates business logic, keeping controllers thin and focused.

**Best Practices:**
- One service per domain entity (PostService, UserService)
- Services should be stateless
- Complex business logic goes here, not in controllers
- Services can call multiple repositories

**Example:**
```php
class PostService
{
    public function __construct(
        protected PostRepositoryInterface $postRepository,
        protected FileUploadService $fileUploadService
    ) {}

    public function createPost(CreatePostDTO $dto, ?UploadedFile $image): Post
    {
        // Business logic
        if ($image) {
            $dto->content_image = $this->fileUploadService->upload($image, 'posts');
        }

        return $this->postRepository->create($dto->toArray());
    }
}
```

---

### 4. Data Transfer Objects (DTOs)

**Why:** Type-safe data transfer between layers, auto-completion in IDEs, immutability.

**Best Practices:**
- Use readonly properties (PHP 8.2+)
- Provide static factory methods
- Keep DTOs simple and focused

**Example:**
```php
class CreatePostDTO
{
    public function __construct(
        public readonly string $user_id,
        public readonly ?string $content_text,
        public readonly ?string $content_image,
        public readonly string $visibility = 'public',
    ) {}

    public static function fromRequest(array $data, string $userId): self
    {
        return new self(
            user_id: $userId,
            content_text: $data['content_text'] ?? null,
            content_image: $data['content_image'] ?? null,
            visibility: $data['visibility'] ?? 'public',
        );
    }

    public function toArray(): array
    {
        return [
            'user_id' => $this->user_id,
            'content_text' => $this->content_text,
            'content_image' => $this->content_image,
            'visibility' => $this->visibility,
        ];
    }
}
```

---

## 🔐 Security Best Practices

### 1. Authentication & Authorization

**JWT Authentication:**
```php
// Always verify token expiration
'ttl' => 60, // 60 minutes

// Use strong secrets
JWT_SECRET=generate-with-php-artisan-jwt-secret

// Invalidate tokens on logout
JWTAuth::invalidate(JWTAuth::getToken());
```

**Authorization with Policies:**
```php
// PostPolicy
public function update(User $user, Post $post): bool
{
    return $user->id === $post->user_id;
}

// Controller
$this->authorize('update', $post);
```

### 2. Input Validation

**Always validate user input:**
```php
// Form Request
public function rules(): array
{
    return [
        'email' => 'required|email|max:255',
        'password' => 'required|string|min:8',
        'content_image' => 'nullable|image|max:5120|mimes:jpeg,png,gif',
    ];
}
```

**Custom validation messages:**
```php
public function messages(): array
{
    return [
        'content_image.max' => 'Image must not exceed 5MB.',
    ];
}
```

### 3. SQL Injection Prevention

**Use Eloquent ORM (automatic parameterization):**
```php
// Good ✓
Post::where('user_id', $userId)->get();

// Bad ✗ (vulnerable to SQL injection)
DB::select("SELECT * FROM posts WHERE user_id = $userId");

// If you must use raw queries, use bindings
DB::select('SELECT * FROM posts WHERE user_id = ?', [$userId]);
```

### 4. XSS Prevention

**Laravel automatically escapes output:**
```blade
{{-- Blade templates --}}
{{ $post->content_text }}  <!-- Escaped automatically -->
{!! $post->content_text !!}  <!-- NOT escaped, avoid unless needed -->
```

**API Resources handle this:**
```php
// Resource automatically sanitizes
public function toArray($request): array
{
    return [
        'content_text' => $this->content_text, // Safe
    ];
}
```

### 5. File Upload Security

**Validate file types and sizes:**
```php
'content_image' => [
    'nullable',
    'file',
    'mimes:jpeg,png,gif,webp',  // Whitelist allowed types
    'max:5120',  // 5MB max
],

// Store with generated names
$path = $file->store('posts', 'public');  // Random name
```

---

## 🚀 Performance Best Practices

### 1. Query Optimization

**Always use eager loading:**
```php
// Good ✓ (1 query for posts + 1 for users)
Post::with('user')->get();

// Bad ✗ (1 + N queries)
$posts = Post::all();
foreach ($posts as $post) {
    $post->user;  // N additional queries
}
```

**Use withCount() for counting:**
```php
// Good ✓ (single query with subquery)
Post::withCount(['likes', 'comments'])->get();

// Bad ✗ (N+1 queries)
foreach ($posts as $post) {
    $post->likes->count();
}
```

**Use addSelect() for computed columns:**
```php
Post::query()
    ->addSelect([
        'is_liked' => Like::whereColumn('likeable_id', 'posts.id')
            ->where('user_id', auth()->id())
            ->selectRaw('count(*)')
    ])
    ->get();
```

### 2. Pagination

**Use cursor pagination for large datasets:**
```php
// Good ✓ (constant time, no OFFSET)
Post::orderBy('created_at', 'desc')->cursorPaginate(20);

// Bad ✗ (slower with large offsets)
Post::orderBy('created_at', 'desc')->paginate(20);
```

### 3. Caching

**Cache frequently accessed data:**
```php
// Cache for 5 minutes
Cache::remember("user.{$id}.feed", 300, function () use ($id) {
    return $this->postRepository->getFeed($id);
});

// Cache with tags (easier invalidation)
Cache::tags(['feed', "user:{$id}"])->remember("feed:{$id}", 300, fn() => $data);

// Invalidate tagged cache
Cache::tags(['feed'])->flush();
```

### 4. Database Indexing

**Index foreign keys and frequently queried columns:**
```php
// Migration
$table->index('user_id');
$table->index('created_at');
$table->index(['visibility', 'created_at']);  // Composite index
```

**Check index usage:**
```sql
-- PostgreSQL
SELECT * FROM pg_stat_user_indexes
WHERE idx_scan < 100;  -- Unused indexes
```

---

## 🧪 Testing Best Practices

### 1. Unit Tests

**Test services independently:**
```php
class PostServiceTest extends TestCase
{
    public function test_create_post()
    {
        $mockRepo = Mockery::mock(PostRepositoryInterface::class);
        $mockRepo->shouldReceive('create')->once()->andReturn(new Post());

        $service = new PostService($mockRepo);
        $dto = new CreatePostDTO(/* data */);

        $result = $service->createPost($dto);

        $this->assertInstanceOf(Post::class, $result);
    }
}
```

### 2. Feature Tests

**Test API endpoints:**
```php
public function test_user_can_create_post()
{
    $user = User::factory()->create();
    $token = JWTAuth::fromUser($user);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer ' . $token,
    ])->postJson('/api/posts', [
        'content_text' => 'Test post',
        'visibility' => 'public',
    ]);

    $response->assertStatus(201)
             ->assertJsonStructure(['success', 'message', 'data']);
}
```

### 3. Database Testing

**Use factories and seeders:**
```php
public function test_feed_returns_public_posts()
{
    $user = User::factory()->create();
    Post::factory()->public()->count(5)->create();
    Post::factory()->private()->count(3)->create();

    $feed = $this->postRepository->getFeed($user->id);

    $this->assertCount(5, $feed);  // Only public posts
}
```

---

## 📝 Code Quality Best Practices

### 1. SOLID Principles

**Single Responsibility:**
```php
// Good ✓ - One responsibility
class PostService {
    public function createPost() { /* ... */ }
}

class FileUploadService {
    public function upload() { /* ... */ }
}

// Bad ✗ - Multiple responsibilities
class PostService {
    public function createPost() { /* ... */ }
    public function uploadImage() { /* ... */ }
    public function sendNotification() { /* ... */ }
}
```

**Dependency Inversion:**
```php
// Good ✓ - Depend on abstractions
public function __construct(PostRepositoryInterface $repo) {}

// Bad ✗ - Depend on concrete classes
public function __construct(PostRepository $repo) {}
```

### 2. Naming Conventions

**Follow Laravel conventions:**
```php
// Controllers: PascalCase, singular, ends with "Controller"
class PostController extends Controller {}

// Models: PascalCase, singular
class Post extends Model {}

// Methods: camelCase, descriptive
public function getUserPosts() {}

// Variables: camelCase
$userPosts = [];

// Database tables: snake_case, plural
Schema::create('user_posts', function () {});
```

### 3. Code Documentation

**Document complex logic:**
```php
/**
 * Get optimized feed for authenticated user.
 *
 * Retrieves public posts and user's own private posts with eager loading
 * and computed columns for optimal performance.
 *
 * @param string $userId
 * @param int $perPage
 * @return CursorPaginator
 */
public function getFeed(string $userId, int $perPage = 20): CursorPaginator
{
    return $this->model->query()
        ->with(['user:id,first_name,last_name'])
        ->withCount(['likes', 'comments'])
        ->addSelect([/* computed columns */])
        ->cursorPaginate($perPage);
}
```

---

## 🔄 API Design Best Practices

### 1. Consistent Response Format

**Always use the same structure:**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": { /* response data */ }
}
```

**Implement with trait:**
```php
trait ApiResponseTrait
{
    protected function successResponse($data, string $message, int $code = 200)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data
        ], $code);
    }

    protected function errorResponse(string $message, $errors = null, int $code = 400)
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ], $code);
    }
}
```

### 2. RESTful Routing

**Follow REST conventions:**
```php
GET    /api/posts           # List posts
POST   /api/posts           # Create post
GET    /api/posts/{id}      # Show post
PUT    /api/posts/{id}      # Update post
DELETE /api/posts/{id}      # Delete post

POST   /api/posts/{id}/like # Toggle like (non-REST, but common)
```

### 3. HTTP Status Codes

**Use appropriate codes:**
- 200: OK (successful GET, PUT, DELETE)
- 201: Created (successful POST)
- 400: Bad Request (validation error)
- 401: Unauthorized (not authenticated)
- 403: Forbidden (not authorized)
- 404: Not Found (resource doesn't exist)
- 422: Unprocessable Entity (validation failed)
- 429: Too Many Requests (rate limit)
- 500: Internal Server Error

### 4. API Versioning

**Plan for future versions:**
```php
// Option 1: URL versioning
Route::prefix('v1')->group(function () {
    Route::get('/posts', [PostController::class, 'index']);
});

// Option 2: Header versioning
Accept: application/vnd.api.v1+json
```

---

## 🛠️ Development Workflow

### 1. Environment Configuration

**Use .env for configuration:**
```env
# Never commit .env
# Always update .env.example

APP_ENV=local
APP_DEBUG=true  # false in production

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1

CACHE_DRIVER=redis  # file for local dev
QUEUE_CONNECTION=database  # redis for production
```

### 2. Git Workflow

**Branch naming:**
```bash
feature/add-like-system
bugfix/fix-feed-query
hotfix/security-patch
```

**Commit messages:**
```bash
# Good ✓
git commit -m "feat: add like toggle functionality"
git commit -m "fix: resolve N+1 query in feed"
git commit -m "refactor: extract upload logic to service"

# Bad ✗
git commit -m "updates"
git commit -m "fix bug"
```

### 3. Code Review Checklist

- [ ] Follows project architecture patterns
- [ ] No N+1 queries
- [ ] Proper input validation
- [ ] Error handling implemented
- [ ] Tests written and passing
- [ ] Documentation updated
- [ ] No sensitive data in code
- [ ] Performance considered

---

## 📊 Monitoring & Logging

### 1. Structured Logging

**Log important events:**
```php
// Good ✓
Log::info('Post created', [
    'user_id' => $userId,
    'post_id' => $postId,
    'visibility' => $visibility,
    'duration_ms' => $duration
]);

// Bad ✗
Log::info('Post created');
```

### 2. Error Tracking

**Don't expose errors in production:**
```php
// .env
APP_DEBUG=false

// Use error tracking service
// Sentry, Bugsnag, Rollbar
SENTRY_LARAVEL_DSN=your-sentry-dsn
```

### 3. Performance Monitoring

**Track slow queries:**
```php
DB::listen(function ($query) {
    if ($query->time > 100) {
        Log::warning('Slow query detected', [
            'sql' => $query->sql,
            'time' => $query->time
        ]);
    }
});
```

---

## 🚦 Deployment Best Practices

### 1. Pre-Deployment Checklist

- [ ] Run tests: `php artisan test`
- [ ] Clear caches: `php artisan optimize:clear`
- [ ] Cache config: `php artisan config:cache`
- [ ] Cache routes: `php artisan route:cache`
- [ ] Optimize autoloader: `composer dump-autoload --optimize`
- [ ] Run migrations: `php artisan migrate --force`
- [ ] Check .env configuration
- [ ] Backup database

### 2. Zero-Downtime Deployment

**Use deployment tools:**
- Laravel Forge
- Envoyer
- Deployer

**Basic strategy:**
```bash
# 1. Deploy to new directory
# 2. Run migrations
# 3. Swap symlink
# 4. Restart services
# 5. Keep previous release for rollback
```

### 3. Post-Deployment

- [ ] Verify application is running
- [ ] Check error logs
- [ ] Run smoke tests
- [ ] Monitor performance metrics
- [ ] Keep rollback plan ready

---

## 🎯 Key Takeaways

1. **Architecture**: Follow clean architecture with clear separation of concerns
2. **Security**: Validate all input, use policies, protect against common vulnerabilities
3. **Performance**: Optimize queries, use caching, implement proper indexing
4. **Testing**: Write tests for critical functionality
5. **Code Quality**: Follow SOLID principles, maintain consistency
6. **API Design**: RESTful routes, consistent responses, proper status codes
7. **Monitoring**: Log important events, track errors, monitor performance
8. **Deployment**: Automate, test before deploy, have rollback plan

---

## 📚 Additional Resources

- [Laravel Documentation](https://laravel.com/docs)
- [PostgreSQL Performance Guide](https://wiki.postgresql.org/wiki/Performance_Optimization)
- [REST API Best Practices](https://restfulapi.net/)
- [SOLID Principles](https://www.digitalocean.com/community/conceptual_articles/s-o-l-i-d-the-first-five-principles-of-object-oriented-design)
- [Laravel Best Practices](https://github.com/alexeymezenin/laravel-best-practices)

---

**Remember:** Best practices are guidelines, not rigid rules. Adapt them to your specific needs and context.
