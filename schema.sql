-- ============================================================
-- Social Feed Backend - PostgreSQL Database Schema
-- High-Scale Architecture with UUID Primary Keys
-- Optimized for 20-25 Million Monthly Traffic
-- ============================================================

-- Enable UUID extension
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";

-- ============================================================
-- Users Table
-- ============================================================
CREATE TABLE users (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- Indexes for users table
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_created_at ON users(created_at);

COMMENT ON TABLE users IS 'User accounts for the social feed system';
COMMENT ON COLUMN users.id IS 'Unique identifier using UUID v4';
COMMENT ON COLUMN users.email IS 'Unique email address for authentication';

-- ============================================================
-- Posts Table
-- ============================================================
CREATE TABLE posts (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID NOT NULL,
    content_text TEXT NULL,
    content_image VARCHAR(500) NULL,
    visibility VARCHAR(20) NOT NULL DEFAULT 'public' CHECK (visibility IN ('public', 'private')),
    created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_posts_user_id FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Indexes for posts table (critical for feed performance)
CREATE INDEX idx_posts_user_id ON posts(user_id);
CREATE INDEX idx_posts_created_at ON posts(created_at DESC);
CREATE INDEX idx_posts_visibility ON posts(visibility);
CREATE INDEX idx_posts_user_visibility ON posts(user_id, visibility);
CREATE INDEX idx_posts_visibility_created ON posts(visibility, created_at DESC);

COMMENT ON TABLE posts IS 'User posts with text and/or image content';
COMMENT ON COLUMN posts.visibility IS 'Post visibility: public (everyone) or private (owner only)';
COMMENT ON COLUMN posts.content_image IS 'Path to uploaded image in storage';

-- ============================================================
-- Comments Table
-- ============================================================
CREATE TABLE comments (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID NOT NULL,
    post_id UUID NOT NULL,
    parent_id UUID NULL,
    comment_text TEXT NOT NULL,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_comments_user_id FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_comments_post_id FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    CONSTRAINT fk_comments_parent_id FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE
);

-- Indexes for comments table
CREATE INDEX idx_comments_user_id ON comments(user_id);
CREATE INDEX idx_comments_post_id ON comments(post_id);
CREATE INDEX idx_comments_parent_id ON comments(parent_id);
CREATE INDEX idx_comments_created_at ON comments(created_at DESC);
CREATE INDEX idx_comments_post_created ON comments(post_id, created_at DESC);

COMMENT ON TABLE comments IS 'Comments and replies on posts';
COMMENT ON COLUMN comments.parent_id IS 'NULL for top-level comments, references comment.id for replies';

-- ============================================================
-- Likes Table (Polymorphic)
-- ============================================================
CREATE TABLE likes (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID NOT NULL,
    likeable_id UUID NOT NULL,
    likeable_type VARCHAR(255) NOT NULL,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_likes_user_id FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Indexes for likes table (critical for like counts)
CREATE INDEX idx_likes_user_id ON likes(user_id);
CREATE INDEX idx_likes_likeable_id ON likes(likeable_id);
CREATE INDEX idx_likes_likeable_type ON likes(likeable_type);
CREATE INDEX idx_likes_polymorphic ON likes(likeable_id, likeable_type);
CREATE UNIQUE INDEX idx_likes_unique ON likes(user_id, likeable_id, likeable_type);

COMMENT ON TABLE likes IS 'Polymorphic likes for posts, comments, and replies';
COMMENT ON COLUMN likes.likeable_type IS 'Model class name (e.g., App\Models\Post, App\Models\Comment)';
COMMENT ON COLUMN likes.likeable_id IS 'UUID of the liked entity';

-- ============================================================
-- Password Reset Tokens Table
-- ============================================================
CREATE TABLE password_reset_tokens (
    email VARCHAR(255) PRIMARY KEY,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_password_reset_tokens_email ON password_reset_tokens(email);

COMMENT ON TABLE password_reset_tokens IS 'Tokens for password reset functionality';

-- ============================================================
-- Sessions Table (for Laravel session driver)
-- ============================================================
CREATE TABLE sessions (
    id VARCHAR(255) PRIMARY KEY,
    user_id UUID NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    payload TEXT NOT NULL,
    last_activity INTEGER NOT NULL
);

CREATE INDEX idx_sessions_user_id ON sessions(user_id);
CREATE INDEX idx_sessions_last_activity ON sessions(last_activity);

COMMENT ON TABLE sessions IS 'Laravel session storage';

-- ============================================================
-- Cache Table (for Laravel cache driver)
-- ============================================================
CREATE TABLE cache (
    key VARCHAR(255) PRIMARY KEY,
    value TEXT NOT NULL,
    expiration INTEGER NOT NULL
);

CREATE INDEX idx_cache_expiration ON cache(expiration);

COMMENT ON TABLE cache IS 'Laravel cache storage for improved performance';

-- ============================================================
-- Cache Locks Table
-- ============================================================
CREATE TABLE cache_locks (
    key VARCHAR(255) PRIMARY KEY,
    owner VARCHAR(255) NOT NULL,
    expiration INTEGER NOT NULL
);

COMMENT ON TABLE cache_locks IS 'Laravel cache lock mechanism';

-- ============================================================
-- Jobs Table (for Laravel queue system)
-- ============================================================
CREATE TABLE jobs (
    id BIGSERIAL PRIMARY KEY,
    queue VARCHAR(255) NOT NULL,
    payload TEXT NOT NULL,
    attempts SMALLINT NOT NULL DEFAULT 0,
    reserved_at INTEGER NULL,
    available_at INTEGER NOT NULL,
    created_at INTEGER NOT NULL
);

CREATE INDEX idx_jobs_queue ON jobs(queue);
CREATE INDEX idx_jobs_reserved_at ON jobs(reserved_at);

COMMENT ON TABLE jobs IS 'Laravel queue jobs for async processing';

-- ============================================================
-- Job Batches Table
-- ============================================================
CREATE TABLE job_batches (
    id VARCHAR(255) PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    total_jobs INTEGER NOT NULL,
    pending_jobs INTEGER NOT NULL,
    failed_jobs INTEGER NOT NULL,
    failed_job_ids TEXT NOT NULL,
    options TEXT NULL,
    cancelled_at INTEGER NULL,
    created_at INTEGER NOT NULL,
    finished_at INTEGER NULL
);

COMMENT ON TABLE job_batches IS 'Laravel batch job tracking';

-- ============================================================
-- Failed Jobs Table
-- ============================================================
CREATE TABLE failed_jobs (
    id BIGSERIAL PRIMARY KEY,
    uuid UUID UNIQUE NOT NULL DEFAULT uuid_generate_v4(),
    connection TEXT NOT NULL,
    queue TEXT NOT NULL,
    payload TEXT NOT NULL,
    exception TEXT NOT NULL,
    failed_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_failed_jobs_uuid ON failed_jobs(uuid);

COMMENT ON TABLE failed_jobs IS 'Failed Laravel queue jobs for debugging';

-- ============================================================
-- Performance Optimization Tips
-- ============================================================
-- 1. For production, consider partitioning large tables (posts, comments, likes) by created_at
-- 2. Use PostgreSQL connection pooling (PgBouncer recommended)
-- 3. Enable query plan caching
-- 4. Monitor slow query log and add indexes as needed
-- 5. Consider read replicas for scaling reads
-- 6. Use Redis for caching frequently accessed data (user sessions, feed cache)
-- 7. Implement database-level rate limiting if needed

-- ============================================================
-- Additional Indexes for High-Scale Performance
-- ============================================================

-- Composite index for feed queries (most critical)
CREATE INDEX idx_posts_feed_query ON posts(visibility, created_at DESC) WHERE visibility = 'public';

-- Index for user's own posts
CREATE INDEX idx_posts_user_posts ON posts(user_id, created_at DESC);

-- Index for counting likes per post
CREATE INDEX idx_likes_post_count ON likes(likeable_id, likeable_type) WHERE likeable_type = 'App\Models\Post';

-- Index for counting comments per post
CREATE INDEX idx_comments_count ON comments(post_id);

-- ============================================================
-- Sample Queries for Testing Performance
-- ============================================================

-- Get feed for authenticated user (public posts + own private posts)
-- EXPLAIN ANALYZE
-- SELECT * FROM posts
-- WHERE visibility = 'public' OR (user_id = 'user-uuid-here' AND visibility = 'private')
-- ORDER BY created_at DESC
-- LIMIT 20;

-- Get post with like count
-- EXPLAIN ANALYZE
-- SELECT p.*,
--        (SELECT COUNT(*) FROM likes WHERE likeable_id = p.id AND likeable_type = 'App\Models\Post') as likes_count
-- FROM posts p
-- WHERE p.id = 'post-uuid-here';

-- ============================================================
-- End of Schema
-- ============================================================
