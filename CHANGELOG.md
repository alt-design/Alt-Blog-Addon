# Changelog

All notable changes to `alt-design/alt-blog` are listed here. This project follows [semantic versioning](https://semver.org): a major version for anything that breaks templates using the addon.

## 1.2.1 - 2026-12-23

### Fixed

- "Account that owns this post" stays hidden on the post screen for people who cannot edit other authors' posts. Statamic showed it to them read only, as an account ID. A site that has changed the field's visibility from Hidden is not affected.

## 1.2.0 - 2026-12-23

### Added

- The tab Alt Sitemap adds to posts, pages, authors, categories and tags is called "Sitemap" rather than "Alt Sitemap". Nothing changes on a site without Alt Sitemap.

## 1.1.1 - 2026-12-10

### Fixed

- A search term sent as a list, such as `?q[]=a`, is ignored instead of giving a server error on every page that shows the search box.

## 1.1.0 - 2026-12-10

### Added

- Description for search results and link previews: a post's standfirst, a category or tag's description, or an author's bio, and otherwise "What the site is about" from Brand, passed to Alt SEO when the editor has not written one in Search and sharing.

## 1.0.0 - 2026-12-02

### Added

- RSS feed at `/feed`, with each post's text and images, and the `{{ alt_blog:feed }}` discovery link.
- Structured data with `{{ alt_blog:schema }}`: `BlogPosting`, `Person`, `BreadcrumbList`, `WebSite` and `Organization`.
- Related posts with `{{ alt_blog:related }}`: the editor's picks, then the same category, then shared tags.
- Table of contents with `{{ alt_blog:toc }}` and the `heading_ids` modifier.
- Link preview image: the featured image cropped to 1200 by 630 around its focal point, passed to Alt SEO.
- `noindex` on tag pages with fewer posts than the Blog settings threshold, through Alt SEO.
- Author filled in on new posts from the signed-in user's linked author entry.
- `blog_welcome` and `blog_posts` dashboard widgets.
- Editor's guide in the control panel.
