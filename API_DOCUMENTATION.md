# Social Feed API Documentation

## Base URL
```
http://localhost:8000/api
```

## Authentication
This API uses JWT (JSON Web Token) authentication. Include the token in the Authorization header:
```
Authorization: Bearer {your_token_here}
```

---

## Authentication Endpoints

### Register
Create a new user account.

**Endpoint:** `POST /api/auth/register`

**Rate Limit:** 3 requests per minute

**Request Body:**
```json
{
  "first_name": "John",
  "last_name": "Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "message": "User registered successfully",
  "data": {
    "user": {
      "id": "9d123456-7890-abcd-ef12-3456789abcde",
      "first_name": "John",
      "last_name": "Doe",
      "full_name": "John Doe",
      "email": "john@example.com",
      "created_at": "2024-01-01T00:00:00.000000Z",
      "updated_at": "2024-01-01T00:00:00.000000Z"
    },
    "token": "eyJ0eXAiOiJKV1QiLCJhbGc..."
  }
}
```

---

### Login
Authenticate and receive a JWT token.

**Endpoint:** `POST /api/auth/login`

**Rate Limit:** 5 requests per minute

**Request Body:**
```json
{
  "email": "john@example.com",
  "password": "password123"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": {
      "id": "9d123456-7890-abcd-ef12-3456789abcde",
      "first_name": "John",
      "last_name": "Doe",
      "full_name": "John Doe",
      "email": "john@example.com",
      "created_at": "2024-01-01T00:00:00.000000Z",
      "updated_at": "2024-01-01T00:00:00.000000Z"
    },
    "token": "eyJ0eXAiOiJKV1QiLCJhbGc..."
  }
}
```

---

### Logout
Invalidate the current JWT token.

**Endpoint:** `POST /api/auth/logout`

**Headers:** `Authorization: Bearer {token}`

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Logout successful",
  "data": null
}
```

---

### Get Current User
Get authenticated user information.

**Endpoint:** `GET /api/auth/me`

**Headers:** `Authorization: Bearer {token}`

**Response (200 OK):**
```json
{
  "success": true,
  "message": "User retrieved successfully",
  "data": {
    "id": "9d123456-7890-abcd-ef12-3456789abcde",
    "first_name": "John",
    "last_name": "Doe",
    "full_name": "John Doe",
    "email": "john@example.com",
    "created_at": "2024-01-01T00:00:00.000000Z",
    "updated_at": "2024-01-01T00:00:00.000000Z"
  }
}
```

---

## Post Endpoints

### Get Feed
Get paginated feed of posts (public + user's private posts).

**Endpoint:** `GET /api/posts`

**Headers:** `Authorization: Bearer {token}`

**Query Parameters:**
- `cursor` (optional): Pagination cursor for next page

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Feed retrieved successfully",
  "data": [
    {
      "id": "9d234567-8901-bcde-f234-567890abcdef",
      "user": {
        "id": "9d123456-7890-abcd-ef12-3456789abcde",
        "first_name": "John",
        "last_name": "Doe",
        "full_name": "John Doe",
        "email": "john@example.com"
      },
      "content_text": "Hello world! This is my first post.",
      "content_image": null,
      "visibility": "public",
      "likes_count": 5,
      "comments_count": 3,
      "is_liked_by_me": false,
      "created_at": "2024-01-01T00:00:00.000000Z",
      "updated_at": "2024-01-01T00:00:00.000000Z"
    }
  ],
  "meta": {
    "per_page": 20,
    "next_cursor": "eyJpZCI...",
    "prev_cursor": null
  }
}
```

---

### Get Single Post
Get a specific post by ID.

**Endpoint:** `GET /api/posts/{id}`

**Headers:** `Authorization: Bearer {token}`

**Response (200 OK):** Same as post object in feed

---

### Create Post
Create a new post with optional image.

**Endpoint:** `POST /api/posts`

**Headers:**
- `Authorization: Bearer {token}`
- `Content-Type: multipart/form-data` (if uploading image)

**Rate Limit:** 10 posts per minute

**Request Body (Form Data):**
```
content_text: "This is my post text" (optional if image provided)
content_image: [file] (optional, max 5MB, jpg/jpeg/png/gif)
visibility: "public" or "private" (optional, default: "public")
```

**Response (201 Created):**
```json
{
  "success": true,
  "message": "Post created successfully",
  "data": {
    "id": "9d234567-8901-bcde-f234-567890abcdef",
    "user": {...},
    "content_text": "This is my post text",
    "content_image": "/storage/posts/image123.jpg",
    "visibility": "public",
    "likes_count": 0,
    "comments_count": 0,
    "is_liked_by_me": false,
    "created_at": "2024-01-01T00:00:00.000000Z",
    "updated_at": "2024-01-01T00:00:00.000000Z"
  }
}
```

---

### Update Post
Update an existing post (owner only).

**Endpoint:** `PUT /api/posts/{id}`

**Headers:** `Authorization: Bearer {token}`

**Request Body:**
```json
{
  "content_text": "Updated post text",
  "visibility": "private"
}
```

**Response (200 OK):** Same as post object

---

### Delete Post
Delete a post (owner only).

**Endpoint:** `DELETE /api/posts/{id}`

**Headers:** `Authorization: Bearer {token}`

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Post deleted successfully",
  "data": null
}
```

---

## Comment Endpoints

### Get Post Comments
Get all comments for a specific post.

**Endpoint:** `GET /api/posts/{post_id}/comments`

**Headers:** `Authorization: Bearer {token}`

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Comments retrieved successfully",
  "data": [
    {
      "id": "9d345678-9012-cdef-3456-7890abcdef01",
      "user": {...},
      "post_id": "9d234567-8901-bcde-f234-567890abcdef",
      "parent_id": null,
      "comment_text": "Great post!",
      "likes_count": 2,
      "replies_count": 1,
      "replies": [...],
      "is_reply": false,
      "created_at": "2024-01-01T00:00:00.000000Z",
      "updated_at": "2024-01-01T00:00:00.000000Z"
    }
  ]
}
```

---

### Create Comment
Add a comment to a post.

**Endpoint:** `POST /api/posts/{post_id}/comments`

**Headers:** `Authorization: Bearer {token}`

**Rate Limit:** 20 comments per minute

**Request Body:**
```json
{
  "comment_text": "This is my comment"
}
```

**Response (201 Created):** Same as comment object

---

### Create Reply
Reply to a comment.

**Endpoint:** `POST /api/comments/{comment_id}/replies`

**Headers:** `Authorization: Bearer {token}`

**Rate Limit:** 20 replies per minute

**Request Body:**
```json
{
  "comment_text": "This is my reply"
}
```

**Response (201 Created):** Same as comment object with `parent_id` set

---

### Delete Comment
Delete a comment (owner only).

**Endpoint:** `DELETE /api/comments/{id}`

**Headers:** `Authorization: Bearer {token}`

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Comment deleted successfully",
  "data": null
}
```

---

## Like Endpoints

### Toggle Like on Post
Like or unlike a post.

**Endpoint:** `POST /api/posts/{post_id}/like`

**Headers:** `Authorization: Bearer {token}`

**Rate Limit:** 30 likes per minute

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Post liked",
  "data": {
    "action": "liked",
    "liked": true
  }
}
```

---

### Toggle Like on Comment
Like or unlike a comment.

**Endpoint:** `POST /api/comments/{comment_id}/like`

**Headers:** `Authorization: Bearer {token}`

**Rate Limit:** 30 likes per minute

**Response (200 OK):** Same as post like response

---

### Get Post Likes
Get list of users who liked a post.

**Endpoint:** `GET /api/posts/{post_id}/likes`

**Headers:** `Authorization: Bearer {token}`

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Likes retrieved successfully",
  "data": [
    {
      "id": "9d123456-7890-abcd-ef12-3456789abcde",
      "first_name": "John",
      "last_name": "Doe",
      "full_name": "John Doe",
      "email": "john@example.com"
    }
  ]
}
```

---

### Get Comment Likes
Get list of users who liked a comment.

**Endpoint:** `GET /api/comments/{comment_id}/likes`

**Headers:** `Authorization: Bearer {token}`

**Response (200 OK):** Same as post likes response

---

## Error Responses

### Validation Error (422)
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "email": ["The email field is required."]
  }
}
```

### Unauthorized (401)
```json
{
  "success": false,
  "message": "Unauthorized"
}
```

### Forbidden (403)
```json
{
  "success": false,
  "message": "You do not have permission to perform this action"
}
```

### Not Found (404)
```json
{
  "success": false,
  "message": "Resource not found"
}
```

### Rate Limit Exceeded (429)
```json
{
  "success": false,
  "message": "Too many requests"
}
```

---

## Rate Limits

| Endpoint | Limit |
|----------|-------|
| Register | 3 per minute |
| Login | 5 per minute |
| Create Post | 10 per minute |
| Create Comment | 20 per minute |
| Create Reply | 20 per minute |
| Toggle Like | 30 per minute |

---

## Notes

1. **Cursor Pagination:** The feed uses cursor-based pagination for better performance with large datasets. Use the `next_cursor` value from the response to get the next page.

2. **Image Uploads:** Images are limited to 5MB and must be in jpg, jpeg, png, or gif format.

3. **Private Posts:** Private posts are only visible to the post owner.

4. **Nested Comments:** Comments can have unlimited levels of nesting through the `parent_id` field.

5. **JWT Token Expiry:** Tokens expire after 60 minutes. Refresh tokens are valid for 2 weeks.

6. **File Storage:** Uploaded images are stored in `/storage/app/public/posts/` and accessible via `/storage/posts/`.

---

## Testing Credentials

After running seeders, you can use these test accounts:

```
Email: john@example.com
Password: password123

Email: jane@example.com
Password: password123

Email: bob@example.com
Password: password123
```

---

**Generated with Laravel 11 + PostgreSQL + JWT Authentication**
