---
title: "ConnectSphere: Technical Report"
subtitle: "Introduction to Database Systems"
---

# Overview and objectives
ConnectSphere is a small social network built with Laravel, Blade, Tailwind and MySQL/MariaDB. The goal is clean relational modelling, integrity enforced in the database, and clear queries.

# Functional requirements
Accounts (register, login, email verification, password reset, deletion); profiles; friend requests; posts with images and visibility; comments, replies and likes; one reaction per post; bookmarks and shares; newsfeed; stories; direct and group messages; notifications; interest groups; hashtags; blocking, reporting and administration.

# Business rules
1. Email and username are unique.
2. A user has one profile.
3. Two users share at most one friendship row; status tracks the request.
4. A post has exactly one author; a user writes zero or many posts.
5. Non-group posts are public or friends-only; group posts have visibility "group" and are read by members.
6. A comment belongs to one post; a reply belongs to the same post as its parent.
7. A user has at most one reaction per post and likes a comment at most once.
8. A story expires after 24 hours and is shown to its author and friends.
9. A group has many members with role admin or member; the application keeps at least one admin.
10. A conversation is direct or group; a participant appears once per conversation.
11. New messages are limited to participants; direct messages also require friendship.
12. Blocking ends the friendship and hides profiles, posts and comments both ways.
13. Only admins review reports or disable accounts.

# Entity-relationship diagram
Crow's-foot notation.

![ERD](erd.png){width=6.5in}

# Relational schema, keys and constraints

### bookmarks

user_id bigint(20) unsigned NOT NULL, post_id bigint(20) unsigned NOT NULL, created_at timestamp NOT NULL

- Primary key (user_id,post_id)
- FK post_id → posts.id, ON DELETE CASCADE
- FK user_id → users.id, ON DELETE CASCADE

### cache

key varchar(255) NOT NULL, value mediumtext NOT NULL, expiration bigint(20) NOT NULL

- Primary key (key)

### cache_locks

key varchar(255) NOT NULL, owner varchar(255) NOT NULL, expiration bigint(20) NOT NULL

- Primary key (key)

### comment_likes

comment_id bigint(20) unsigned NOT NULL, user_id bigint(20) unsigned NOT NULL, created_at timestamp NOT NULL

- Primary key (comment_id,user_id)
- FK comment_id → comments.id, ON DELETE CASCADE
- FK user_id → users.id, ON DELETE CASCADE

### comments

id bigint(20) unsigned NOT NULL, post_id bigint(20) unsigned NOT NULL, user_id bigint(20) unsigned NOT NULL, parent_id bigint(20) unsigned, body text NOT NULL, created_at timestamp, updated_at timestamp

- Primary key (id)
- Unique (post_id,id)
- FK parent_id → comments.id, ON DELETE CASCADE
- FK post_id → comments.post_id, ON DELETE CASCADE
- FK post_id → posts.id, ON DELETE CASCADE
- FK user_id → users.id, ON DELETE CASCADE
- CHECK chk_comments_body: `char_length(trim(`body`)) > 0`

### conversation_participants

id bigint(20) unsigned NOT NULL, conversation_id bigint(20) unsigned NOT NULL, user_id bigint(20) unsigned NOT NULL, joined_at timestamp NOT NULL, last_read_at timestamp

- Primary key (id)
- Unique (conversation_id,user_id)
- FK conversation_id → conversations.id, ON DELETE CASCADE
- FK user_id → users.id, ON DELETE CASCADE

### conversations

id bigint(20) unsigned NOT NULL, type enum('direct','group') NOT NULL, title varchar(100), direct_key varchar(41), created_by bigint(20) unsigned, created_at timestamp, updated_at timestamp

- Unique (direct_key)
- Primary key (id)
- FK created_by → users.id, ON DELETE SET NULL
- CHECK chk_conversations_type: ``type` = 'direct' and `direct_key` is not null and `title` is null or `type` = 'group' and `direct_key` is null and `title` is not null`

### failed_jobs

id bigint(20) unsigned NOT NULL, uuid varchar(255) NOT NULL, connection varchar(255) NOT NULL, queue varchar(255) NOT NULL, payload longtext NOT NULL, exception longtext NOT NULL, failed_at timestamp NOT NULL

- Unique (uuid)
- Primary key (id)

### friendships

id bigint(20) unsigned NOT NULL, user_one_id bigint(20) unsigned NOT NULL, user_two_id bigint(20) unsigned NOT NULL, requester_id bigint(20) unsigned NOT NULL, status enum('pending','accepted','declined') NOT NULL, responded_at timestamp, created_at timestamp, updated_at timestamp

- Primary key (id)
- Unique (user_one_id,user_two_id)
- FK requester_id → users.id, ON DELETE CASCADE
- FK user_one_id → users.id, ON DELETE CASCADE
- FK user_two_id → users.id, ON DELETE CASCADE
- CHECK chk_friendship_order: ``user_one_id` < `user_two_id``
- CHECK chk_friendship_requester: ``requester_id` = `user_one_id` or `requester_id` = `user_two_id``
- CHECK chk_friendship_responded: ``status` = 'pending' and `responded_at` is null or `status` <> 'pending' and `responded_at` is not null`

### group_members

id bigint(20) unsigned NOT NULL, group_id bigint(20) unsigned NOT NULL, user_id bigint(20) unsigned NOT NULL, role enum('admin','member') NOT NULL, joined_at timestamp NOT NULL

- Primary key (id)
- Unique (group_id,user_id)
- FK group_id → groups.id, ON DELETE CASCADE
- FK user_id → users.id, ON DELETE CASCADE

### group_rules

id bigint(20) unsigned NOT NULL, group_id bigint(20) unsigned NOT NULL, position tinyint(3) unsigned NOT NULL, body varchar(255) NOT NULL

- Primary key (id)
- Unique (group_id,position)
- FK group_id → groups.id, ON DELETE CASCADE

### groups

id bigint(20) unsigned NOT NULL, name varchar(100) NOT NULL, slug varchar(120) NOT NULL, description text NOT NULL, cover_path varchar(255), category enum('tech','creative','lifestyle') NOT NULL, privacy enum('public','private') NOT NULL, created_by bigint(20) unsigned NOT NULL, created_at timestamp, updated_at timestamp

- Unique (name)
- Unique (slug)
- Primary key (id)
- FK created_by → users.id, ON DELETE RESTRICT

### hashtag_post

post_id bigint(20) unsigned NOT NULL, hashtag_id bigint(20) unsigned NOT NULL

- Primary key (post_id,hashtag_id)
- FK hashtag_id → hashtags.id, ON DELETE CASCADE
- FK post_id → posts.id, ON DELETE CASCADE

### hashtags

id bigint(20) unsigned NOT NULL, name varchar(50) NOT NULL, created_at timestamp, updated_at timestamp

- Unique (name)
- Primary key (id)

### job_batches

id varchar(255) NOT NULL, name varchar(255) NOT NULL, total_jobs int(11) NOT NULL, pending_jobs int(11) NOT NULL, failed_jobs int(11) NOT NULL, failed_job_ids longtext NOT NULL, options mediumtext, cancelled_at int(11), created_at int(11) NOT NULL, finished_at int(11)

- Primary key (id)

### jobs

id bigint(20) unsigned NOT NULL, queue varchar(255) NOT NULL, payload longtext NOT NULL, attempts smallint(5) unsigned NOT NULL, reserved_at int(10) unsigned, available_at int(10) unsigned NOT NULL, created_at int(10) unsigned NOT NULL

- Primary key (id)

### messages

id bigint(20) unsigned NOT NULL, conversation_id bigint(20) unsigned NOT NULL, sender_id bigint(20) unsigned, body text NOT NULL, created_at timestamp, updated_at timestamp

- Primary key (id)
- FK conversation_id → conversations.id, ON DELETE CASCADE
- FK sender_id → users.id, ON DELETE SET NULL
- CHECK chk_messages_body: `char_length(trim(`body`)) > 0`

### migrations

id int(10) unsigned NOT NULL, migration varchar(255) NOT NULL, batch int(11) NOT NULL

- Primary key (id)

### notifications

id bigint(20) unsigned NOT NULL, user_id bigint(20) unsigned NOT NULL, actor_id bigint(20) unsigned, type enum('reaction','comment','mention','friend_request','friend_accept','group_invite','group_join') NOT NULL, post_id bigint(20) unsigned, comment_id bigint(20) unsigned, friendship_id bigint(20) unsigned, group_id bigint(20) unsigned, read_at timestamp, created_at timestamp, updated_at timestamp

- Primary key (id)
- FK actor_id → users.id, ON DELETE CASCADE
- FK comment_id → comments.id, ON DELETE CASCADE
- FK friendship_id → friendships.id, ON DELETE CASCADE
- FK group_id → groups.id, ON DELETE CASCADE
- FK post_id → posts.id, ON DELETE CASCADE
- FK user_id → users.id, ON DELETE CASCADE
- CHECK chk_notifications_subject: ``type` in ('reaction','comment','mention') and `post_id` is not null or `type` in ('friend_request','friend_accept') and `friendship_id` is not null or `type` in ('group_invite','group_join') and `group_id` is not null`
- CHECK chk_notifications_not_self: ``actor_id` is null or `actor_id` <> `user_id``

### password_reset_tokens

email varchar(255) NOT NULL, token varchar(255) NOT NULL, created_at timestamp

- Primary key (email)

### post_images

id bigint(20) unsigned NOT NULL, post_id bigint(20) unsigned NOT NULL, path varchar(255) NOT NULL, alt_text varchar(255), position tinyint(3) unsigned NOT NULL, created_at timestamp NOT NULL

- Primary key (id)
- Unique (post_id,position)
- FK post_id → posts.id, ON DELETE CASCADE
- CHECK chk_post_images_position: ``position` < 10`

### post_shares

post_id bigint(20) unsigned NOT NULL, user_id bigint(20) unsigned NOT NULL, created_at timestamp NOT NULL

- Primary key (post_id,user_id)
- FK post_id → posts.id, ON DELETE CASCADE
- FK user_id → users.id, ON DELETE CASCADE

### posts

id bigint(20) unsigned NOT NULL, user_id bigint(20) unsigned NOT NULL, group_id bigint(20) unsigned, body text, visibility enum('public','friends','group') NOT NULL, edited_at timestamp, created_at timestamp, updated_at timestamp

- Primary key (id)
- FK group_id → groups.id, ON DELETE CASCADE
- FK group_id → group_members.group_id, ON DELETE CASCADE
- FK user_id → group_members.user_id, ON DELETE CASCADE
- FK user_id → users.id, ON DELETE CASCADE
- CHECK chk_posts_visibility_group: ``group_id` is null and `visibility` in ('public','friends') or `group_id` is not null and `visibility` = 'group'`

### profiles

user_id bigint(20) unsigned NOT NULL, avatar_path varchar(255), cover_path varchar(255), bio varchar(280), location varchar(100), job_title varchar(100), website varchar(255), birth_date date, created_at timestamp, updated_at timestamp

- Primary key (user_id)
- FK user_id → users.id, ON DELETE CASCADE

### reactions

id bigint(20) unsigned NOT NULL, user_id bigint(20) unsigned NOT NULL, post_id bigint(20) unsigned NOT NULL, type enum('like','love','insightful','celebrate') NOT NULL, created_at timestamp, updated_at timestamp

- Primary key (id)
- Unique (user_id,post_id)
- FK post_id → posts.id, ON DELETE CASCADE
- FK user_id → users.id, ON DELETE CASCADE

### reports

id bigint(20) unsigned NOT NULL, reporter_id bigint(20) unsigned NOT NULL, reported_user_id bigint(20) unsigned NOT NULL, post_id bigint(20) unsigned, comment_id bigint(20) unsigned, target enum('post','comment','user') NOT NULL, reason varchar(500) NOT NULL, status enum('pending','resolved','dismissed') NOT NULL, action enum('none','content_removed','account_disabled') NOT NULL, reviewed_by bigint(20) unsigned, reviewed_at timestamp, created_at timestamp, updated_at timestamp

- Primary key (id)
- FK comment_id → comments.id, ON DELETE SET NULL
- FK post_id → posts.id, ON DELETE SET NULL
- FK reported_user_id → users.id, ON DELETE CASCADE
- FK reporter_id → users.id, ON DELETE CASCADE
- FK reviewed_by → users.id, ON DELETE SET NULL

### sessions

id varchar(255) NOT NULL, user_id bigint(20) unsigned, ip_address varchar(45), user_agent text, payload longtext NOT NULL, last_activity int(11) NOT NULL

- Primary key (id)

### stories

id bigint(20) unsigned NOT NULL, user_id bigint(20) unsigned NOT NULL, media_path varchar(255) NOT NULL, caption varchar(150), created_at timestamp NOT NULL, expires_at timestamp NOT NULL

- Primary key (id)
- FK user_id → users.id, ON DELETE CASCADE
- CHECK chk_stories_expiry: ``expires_at` > `created_at``

### story_views

story_id bigint(20) unsigned NOT NULL, user_id bigint(20) unsigned NOT NULL, viewed_at timestamp NOT NULL

- Primary key (story_id,user_id)
- FK story_id → stories.id, ON DELETE CASCADE
- FK user_id → users.id, ON DELETE CASCADE

### user_blocks

blocker_id bigint(20) unsigned NOT NULL, blocked_id bigint(20) unsigned NOT NULL, created_at timestamp NOT NULL

- Primary key (blocker_id,blocked_id)
- FK blocked_id → users.id, ON DELETE CASCADE
- FK blocker_id → users.id, ON DELETE CASCADE

### users

id bigint(20) unsigned NOT NULL, name varchar(100) NOT NULL, username varchar(30) NOT NULL, email varchar(255) NOT NULL, email_verified_at timestamp, password varchar(255) NOT NULL, role enum('user','admin') NOT NULL, is_active tinyint(1) NOT NULL, last_seen_at timestamp, remember_token varchar(100), created_at timestamp, updated_at timestamp

- Primary key (id)
- Unique (email)
- Unique (username)
- CHECK chk_users_username: ``username` regexp '^[A-Za-z0-9._]{3,30}$'`

# Normalization
**1NF:** columns are atomic; repeating values (images, rules, hashtags, participants) are rows in their own tables.

**2NF:** in tables with composite keys (for example comment_likes, story_views, user_blocks), non-key columns depend on the whole key.

**3NF:** non-key facts depend on the key. Names live only in users and counts are computed with COUNT, not stored.

**Deliberate exceptions:** reports.reported_user_id can be derived from the post or comment, and is kept so the record survives deletion of the content. reports.target records the type for the same reason. conversations.direct_key is derived from the two participants and exists so a UNIQUE constraint can prevent duplicate direct chats.

Rules such as "one admin per group" and "expiry is 24 hours" are enforced by the application; the database checks only that expiry is after creation.

# Important queries
Friends of user 1:

```sql
SELECT IF(user_one_id = 1, user_two_id, user_one_id) AS friend_id
FROM friendships WHERE status = 'accepted' AND 1 IN (user_one_id, user_two_id);
```

Feed with counts (own and friends' posts; blocking filters omitted for brevity):

```sql
SELECT p.id, p.body, COUNT(DISTINCT r.id) AS reactions, COUNT(DISTINCT c.id) AS comments
FROM posts p LEFT JOIN reactions r ON r.post_id = p.id LEFT JOIN comments c ON c.post_id = p.id
WHERE p.group_id IS NULL AND (p.user_id = 1 OR p.user_id IN (
  SELECT IF(user_one_id = 1, user_two_id, user_one_id) FROM friendships
  WHERE status = 'accepted' AND 1 IN (user_one_id, user_two_id)))
GROUP BY p.id, p.body, p.created_at ORDER BY p.created_at DESC;
```

Change a reaction:

```sql
INSERT INTO reactions (user_id, post_id, type, created_at, updated_at) VALUES (1, 1, 'love', NOW(), NOW())
ON DUPLICATE KEY UPDATE type = 'love', updated_at = NOW();
```

Popular hashtags:

```sql
SELECT h.name, COUNT(*) AS uses FROM hashtags h JOIN hashtag_post hp ON hp.hashtag_id = h.id
GROUP BY h.id, h.name ORDER BY uses DESC LIMIT 5;
```

# Implementation and Laravel connection
Migrations define the schema; .env holds DB_CONNECTION, DB_HOST, DB_DATABASE, DB_USERNAME and DB_PASSWORD. Eloquent models map relationships, multi-step writes use transactions, policies enforce permissions, and Blade renders the pages.

# Sample data (row counts in the export)
- bookmarks: 207
- cache: 0
- cache_locks: 0
- comment_likes: 584
- comments: 513
- conversation_participants: 91
- conversations: 40
- failed_jobs: 0
- friendships: 255
- group_members: 200
- group_rules: 54
- groups: 18
- hashtag_post: 216
- hashtags: 32
- job_batches: 0
- jobs: 0
- messages: 297
- migrations: 12
- notifications: 257
- password_reset_tokens: 0
- post_images: 153
- post_shares: 107
- posts: 250
- profiles: 100
- reactions: 819
- reports: 0
- sessions: 0
- stories: 75
- story_views: 215
- user_blocks: 0
- users: 100

# Screenshots
To be added by the team from the running application.

# Conclusion
The schema enforces identity and relationship rules with keys and constraints, while the application enforces visibility and permissions.
