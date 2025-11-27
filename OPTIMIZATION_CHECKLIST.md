# High-Scale Optimization Checklist
## For 20-25 Million Monthly Traffic

This checklist ensures your Social Feed Backend is optimized for high-scale production environments.

---

## ✅ Database Optimization

### PostgreSQL Configuration

- [ ] **Enable Query Plan Caching**
  ```sql
  -- Add to postgresql.conf
  shared_preload_libraries = 'pg_stat_statements'
  pg_stat_statements.track = all
  ```

- [ ] **Optimize Connection Pooling**
  - [ ] Install PgBouncer for connection pooling
  - [ ] Configure pool size based on server capacity
  - [ ] Recommended: 20-30 connections per CPU core
  ```bash
  sudo apt-get install pgbouncer
  # Configure /etc/pgbouncer/pgbouncer.ini
  ```

- [ ] **Configure PostgreSQL Parameters**
  ```conf
  # postgresql.conf
  max_connections = 200
  shared_buffers = 2GB (25% of RAM)
  effective_cache_size = 6GB (75% of RAM)
  work_mem = 16MB
  maintenance_work_mem = 512MB
  random_page_cost = 1.1 (for SSD)
  effective_io_concurrency = 200
  ```

- [ ] **Database Indexes Verification**
  ```sql
  -- Verify all indexes exist
  \di

  -- Check index usage
  SELECT schemaname, tablename, indexname, idx_scan
  FROM pg_stat_user_indexes
  ORDER BY idx_scan ASC;
  ```

- [ ] **Analyze Query Performance**
  ```sql
  -- Enable slow query logging
  ALTER SYSTEM SET log_min_duration_statement = 1000; -- 1 second
  SELECT pg_reload_conf();

  -- Analyze specific queries
  EXPLAIN ANALYZE SELECT * FROM posts WHERE visibility = 'public' ORDER BY created_at DESC LIMIT 20;
  ```

- [ ] **Table Partitioning (for millions of rows)**
  ```sql
  -- Example: Partition posts by month
  CREATE TABLE posts_2024_01 PARTITION OF posts
  FOR VALUES FROM ('2024-01-01') TO ('2024-02-01');
  ```

- [ ] **Vacuum and Analyze Schedule**
  ```sql
  -- Set up autovacuum
  ALTER TABLE posts SET (autovacuum_vacuum_scale_factor = 0.05);
  ALTER TABLE posts SET (autovacuum_analyze_scale_factor = 0.02);
  ```

---

## ✅ Redis Caching

### Setup Redis for High Performance

- [ ] **Install Redis**
  ```bash
  sudo apt-get install redis-server
  redis-cli ping  # Should return PONG
  ```

- [ ] **Configure Laravel to Use Redis**
  ```env
  # .env
  CACHE_DRIVER=redis
  SESSION_DRIVER=redis
  QUEUE_CONNECTION=redis

  REDIS_HOST=127.0.0.1
  REDIS_PASSWORD=null
  REDIS_PORT=6379
  ```

- [ ] **Cache Frequently Accessed Data**
  ```php
  // Example: Cache user's feed for 5 minutes
  Cache::remember("user.{$userId}.feed", 300, function () use ($userId) {
      return $this->postRepository->getFeed($userId);
  });
  ```

- [ ] **Configure Redis Memory Policy**
  ```conf
  # redis.conf
  maxmemory 2gb
  maxmemory-policy allkeys-lru
  ```

---

## ✅ Application-Level Optimization

### Query Optimization

- [ ] **Prevent N+1 Queries**
  - [x] Use `with()` for eager loading relationships
  - [x] Use `withCount()` for counting relationships
  - [x] Implemented in PostRepository

  ```php
  // Good ✓
  Post::with(['user:id,first_name,last_name', 'likes'])->get();

  // Bad ✗
  foreach ($posts as $post) {
      $post->user;  // N+1 query
  }
  ```

- [ ] **Use Cursor Pagination**
  - [x] Implemented in repositories
  - [ ] Ensure frontend uses cursor pagination

  ```php
  // Cursor pagination (fast) ✓
  Post::orderByDesc('created_at')->cursorPaginate(20);

  // Offset pagination (slow for large datasets) ✗
  Post::orderByDesc('created_at')->paginate(20);
  ```

- [ ] **Optimize Feed Queries**
  - [x] Use `addSelect()` for computed columns
  - [x] Index on `visibility` and `created_at`
  - [ ] Consider denormalizing like counts for ultra-fast queries

- [ ] **Database Query Monitoring**
  ```php
  // Add to AppServiceProvider::boot()
  if (app()->environment('local')) {
      DB::listen(function ($query) {
          if ($query->time > 100) { // queries > 100ms
              Log::warning('Slow query', [
                  'sql' => $query->sql,
                  'time' => $query->time
              ]);
          }
      });
  }
  ```

### Caching Strategy

- [ ] **Cache Feed Results**
  ```php
  Cache::tags(['feed', "user:{$userId}"])->remember("feed:{$userId}", 300, function () {
      return $this->getFeed($userId);
  });
  ```

- [ ] **Cache User Data**
  ```php
  Cache::remember("user:{$id}", 3600, function () use ($id) {
      return User::find($id);
  });
  ```

- [ ] **Implement Cache Invalidation**
  ```php
  // When post is created
  Cache::tags(['feed', "user:{$userId}"])->flush();
  ```

- [ ] **Cache Like Counts**
  ```php
  Cache::remember("post:{$postId}:likes_count", 60, function () use ($postId) {
      return Like::where('likeable_id', $postId)->count();
  });
  ```

### Queue Jobs

- [ ] **Setup Queue Workers**
  ```bash
  # Install Supervisor
  sudo apt-get install supervisor

  # Configure worker
  sudo nano /etc/supervisor/conf.d/laravel-worker.conf
  ```

- [ ] **Move Slow Tasks to Queues**
  - [ ] Image processing/resizing
  - [ ] Notification sending
  - [ ] Email sending
  - [ ] Analytics tracking

  ```php
  // Dispatch image processing job
  ProcessPostImage::dispatch($post);
  ```

- [ ] **Configure Multiple Queue Workers**
  ```bash
  # Start 4 queue workers
  php artisan queue:work --queue=high,default,low --sleep=3 --tries=3 --daemon
  ```

---

## ✅ Server Optimization

### PHP Configuration

- [ ] **Optimize PHP Settings**
  ```ini
  # php.ini
  memory_limit = 512M
  max_execution_time = 30
  upload_max_filesize = 10M
  post_max_size = 10M
  opcache.enable=1
  opcache.memory_consumption=256
  opcache.interned_strings_buffer=16
  opcache.max_accelerated_files=10000
  opcache.validate_timestamps=0 (production)
  ```

- [ ] **Enable OPcache**
  ```bash
  # Verify OPcache is enabled
  php -i | grep opcache
  ```

### Laravel Configuration

- [ ] **Cache Configuration Files**
  ```bash
  php artisan config:cache
  php artisan route:cache
  php artisan view:cache
  ```

- [ ] **Optimize Autoloader**
  ```bash
  composer dump-autoload --optimize --classmap-authoritative
  ```

- [ ] **Configure Session Driver**
  ```env
  SESSION_DRIVER=redis  # Fast session storage
  ```

### Web Server (Nginx)

- [ ] **Enable Gzip Compression**
  ```nginx
  gzip on;
  gzip_vary on;
  gzip_min_length 1024;
  gzip_types text/plain text/css application/json application/javascript;
  ```

- [ ] **Configure Worker Processes**
  ```nginx
  worker_processes auto;
  worker_connections 4096;
  ```

- [ ] **Enable HTTP/2**
  ```nginx
  listen 443 ssl http2;
  ```

- [ ] **Configure Caching Headers**
  ```nginx
  location ~* \.(jpg|jpeg|png|gif|ico|css|js)$ {
      expires 1y;
      add_header Cache-Control "public, immutable";
  }
  ```

---

## ✅ CDN & Asset Optimization

- [ ] **Setup CDN for Static Assets**
  - [ ] CloudFlare
  - [ ] AWS CloudFront
  - [ ] Fastly

  ```env
  ASSET_URL=https://cdn.yourdomain.com
  ```

- [ ] **Optimize Images**
  - [ ] Use WebP format
  - [ ] Implement lazy loading
  - [ ] Generate thumbnails for different sizes

  ```php
  // Image optimization job
  Image::make($path)
      ->resize(800, null, function ($constraint) {
          $constraint->aspectRatio();
      })
      ->save();
  ```

- [ ] **Minify Assets**
  ```bash
  npm run build  # Production build with minification
  ```

---

## ✅ Monitoring & Logging

### Application Monitoring

- [ ] **Setup APM (Application Performance Monitoring)**
  - [ ] New Relic
  - [ ] Datadog
  - [ ] Sentry for error tracking

  ```bash
  composer require sentry/sentry-laravel
  ```

- [ ] **Database Query Monitoring**
  - [ ] Enable PostgreSQL pg_stat_statements
  - [ ] Monitor slow queries
  - [ ] Track query patterns

- [ ] **Real-time Monitoring Dashboard**
  - [ ] Grafana + Prometheus
  - [ ] Laravel Telescope (development only)

### Logging

- [ ] **Configure Log Rotation**
  ```bash
  # /etc/logrotate.d/laravel
  /var/www/html/storage/logs/*.log {
      daily
      rotate 14
      compress
      delaycompress
      missingok
      notifempty
  }
  ```

- [ ] **Structure Logging**
  ```php
  Log::info('Post created', [
      'user_id' => $userId,
      'post_id' => $postId,
      'duration' => $duration
  ]);
  ```

---

## ✅ Security Hardening

- [ ] **Rate Limiting (Already Configured)**
  - [x] Login: 5/minute
  - [x] Register: 3/minute
  - [x] Posts: 10/minute
  - [ ] Consider IP-based blocking for repeated violations

- [ ] **Enable CORS Properly**
  ```php
  // config/cors.php
  'allowed_origins' => ['https://yourdomain.com'],
  'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE'],
  ```

- [ ] **Secure Headers**
  ```php
  // Middleware
  $response->headers->set('X-Frame-Options', 'DENY');
  $response->headers->set('X-Content-Type-Options', 'nosniff');
  $response->headers->set('X-XSS-Protection', '1; mode=block');
  ```

- [ ] **Database Security**
  - [ ] Use separate read-only user for read replicas
  - [ ] Encrypt sensitive data at rest
  - [ ] Enable SSL for database connections

---

## ✅ Scaling Strategy

### Horizontal Scaling

- [ ] **Load Balancer Setup**
  - [ ] Nginx load balancer
  - [ ] AWS ELB/ALB
  - [ ] Health checks configured

- [ ] **Stateless Application**
  - [x] JWT tokens (stateless)
  - [ ] Sessions in Redis (shared)
  - [ ] File uploads to S3/cloud storage

- [ ] **Database Read Replicas**
  ```env
  # .env
  DB_READ_HOST=read-replica.database.com
  DB_WRITE_HOST=master.database.com
  ```

### Vertical Scaling

- [ ] **Server Resources**
  - [ ] Minimum 4GB RAM
  - [ ] Minimum 2 CPU cores
  - [ ] SSD storage for database

  **Recommended for 20-25M monthly users:**
  - Web Server: 8GB RAM, 4 CPU cores
  - Database: 16GB RAM, 8 CPU cores, NVMe SSD
  - Redis: 4GB RAM, 2 CPU cores

---

## ✅ Testing & Benchmarking

- [ ] **Load Testing**
  ```bash
  # Using Apache Bench
  ab -n 10000 -c 100 http://localhost:8000/api/feed

  # Using K6
  k6 run load-test.js
  ```

- [ ] **Database Performance Testing**
  ```sql
  -- Benchmark feed query
  EXPLAIN (ANALYZE, BUFFERS)
  SELECT * FROM posts
  WHERE visibility = 'public'
  ORDER BY created_at DESC
  LIMIT 20;
  ```

- [ ] **Monitor Response Times**
  - Target: < 200ms for API responses
  - Target: < 50ms for cached responses
  - Target: < 500ms for complex queries

---

## ✅ Backup & Disaster Recovery

- [ ] **Automated Database Backups**
  ```bash
  # Daily backup script
  pg_dump -U postgres social_feed > backup_$(date +%Y%m%d).sql
  ```

- [ ] **Backup Strategy**
  - [ ] Daily full backups
  - [ ] Hourly incremental backups
  - [ ] Off-site backup storage (S3, etc.)
  - [ ] Test restore procedure monthly

- [ ] **File Storage Backup**
  - [ ] Sync uploaded images to S3
  - [ ] Enable versioning on S3 bucket

---

## 📊 Performance Targets

| Metric | Target | Current |
|--------|--------|---------|
| Feed Load Time | < 200ms | - |
| API Response Time (avg) | < 150ms | - |
| Database Query Time (avg) | < 50ms | - |
| Concurrent Users | 10,000+ | - |
| Requests per Second | 1,000+ | - |
| Error Rate | < 0.1% | - |
| Uptime | 99.9% | - |

---

## 🚀 Quick Wins (Do These First)

1. ✅ Enable Redis caching for sessions and cache
2. ✅ Configure OPcache for PHP
3. ✅ Setup database connection pooling (PgBouncer)
4. ✅ Enable query result caching
5. ✅ Implement feed caching (5-minute TTL)
6. ✅ Move image processing to queues
7. ✅ Enable Gzip compression on web server
8. ✅ Setup CDN for static assets
9. ✅ Configure proper database indexes (already done)
10. ✅ Enable Laravel's config/route caching

---

## 📝 Monthly Checklist

- [ ] Review slow query logs
- [ ] Check disk usage and clean logs
- [ ] Update dependencies and security patches
- [ ] Review and optimize cache hit rates
- [ ] Analyze user behavior patterns
- [ ] Test backup restore procedure
- [ ] Review error logs and fix issues
- [ ] Performance benchmarking
- [ ] Review scaling needs

---

## 📞 Need Help?

- Laravel Performance: https://laravel.com/docs/performance
- PostgreSQL Tuning: https://pgtune.leopard.in.ua/
- Redis Best Practices: https://redis.io/topics/optimization

---

**Remember:** Premature optimization is the root of all evil. Optimize based on real metrics and bottlenecks, not assumptions.
