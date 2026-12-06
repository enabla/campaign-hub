# Database Schema (Single Source of Truth)

> **Conventions:** All tables use `id` (`bigIncrements`), `timestamps()`, and `InnoDB` / `utf8mb4_unicode_ci`. Media paths are relative to `public/uploads/` (disk: `campaign_uploads`).

## 1. `users` (Leader, PA & Field Campaigners)
| Column | Type | Notes |
| :--- | :--- | :--- |
| `id` | bigint | PK |
| `name` | string | Full name |
| `email` | string | Unique login email |
| `phone` | string (nullable) | Campaigner mobile number (`2547XXXXXXXX`) |
| `password` | string | Hashed password |
| `role` | enum | `'leader'`, `'pa'`, `'regional_coordinator'`, `'ward_coordinator'`, `'village_mobilizer'` (default `'village_mobilizer'`) |
| `ward_id` | foreignId (nullable) | Primary assigned ward (`wards.id`, `nullOnDelete`) |
| `village_id` | foreignId (nullable) | Primary assigned village (`villages.id`, `nullOnDelete`) |
| `assigned_ward_ids` | json (nullable) | Array of `ward_id`s for `regional_coordinator` role |
| `registered_by` | foreignId (nullable) | References `users.id` (Leader, PA, or Ward Coordinator who created them) |
| `is_active` | boolean | Allows instant deactivation of a campaigner account (default `true`) |

## 2. `campaign_settings` (Single-Row Global Config)
| Column | Type | Notes |
| :--- | :--- | :--- |
| `id` | bigint | PK |
| `candidate_name` | string | e.g., "Hon. Jane Mwangi" |
| `seat_title_en` / `seat_title_sw` | string | e.g., "Member of Parliament, Tetu Constituency" |
| `candidate_mode` | enum | `'incumbent'`, `'aspirant'` (default `'aspirant'`) |
| `party_name` | string (nullable) | Party or "Independent" |
| `slogan_en` / `slogan_sw` | string (nullable) | Campaign tagline |
| `primary_color` | string | Hex code, default `'#047857'` |
| `secondary_color` | string | Hex code, default `'#B45309'` |
| `whatsapp_number` | string (nullable) | Format `2547XXXXXXXX` |
| `contact_email` | string (nullable) | Official secretariat email |
| `privacy_notice_en` / `privacy_notice_sw` | text (nullable) | ODPC-compliant data notice |

## 3. `wards` & `villages` (Geographic Hierarchy)
- **`wards`**: `id`, `name`, `slug` (unique), `sort_order` (int, default `0`), `timestamps()`.
- **`villages`**:
  | Column | Type | Notes |
  | :--- | :--- | :--- |
  | `id` | bigint | PK |
  | `ward_id` | foreignId | References `wards.id` (`cascadeOnDelete`) |
  | `name` | string | e.g., "Kiamutugu", "Githakwa", "Gatitu" |
  | `slug` | string | Unique per ward (`['ward_id', 'slug']`) |
  | `polling_station` | string (nullable) | Optional nearest polling center reference |
  | `sort_order` | integer | Default `0` |

## 4. `hero_slides` (Motivating Homepage & Section Heroes)
| Column | Type | Notes |
| :--- | :--- | :--- |
| `id` | bigint | PK |
| `placement` | string | `'home'`, `'blog'`, `'manifesto'` (default `'home'`) |
| `badge_en` / `badge_sw` | string (nullable) | Small motivating kicker text |
| `headline_en` / `headline_sw` | string | Bold hero headline |
| `subheadline_en` / `subheadline_sw` | text (nullable) | Supporting inspirational copy |
| `media_type` | enum | `'image'`, `'video_file'`, `'video_embed'` |
| `media_path` | string (nullable) | Image or MP4 path in `public/uploads/heroes/` |
| `video_url` | string (nullable) | YouTube/Vimeo embed URL if `video_embed` |
| `poster_image` | string (nullable) | Fast-loading fallback thumbnail for mobile video |
| `cta_primary_text_en` / `_sw` | string (nullable) | e.g., "Read Our Agenda" |
| `cta_primary_url` | string (nullable) | e.g., `/agenda` |
| `cta_secondary_text_en` / `_sw` | string (nullable) | e.g., "Share Your Views" |
| `cta_secondary_url` | string (nullable) | e.g., `/share-views` |
| `sw_status` | enum | `'none'`, `'pending_ai'`, `'needs_review'`, `'approved'` |
| `is_active` | boolean | Default `true` |
| `sort_order` | integer | Default `0` |

## 5. `sectors` (Dynamic Agenda & "More Sectors" Menu Items)
| Column | Type | Notes |
| :--- | :--- | :--- |
| `id` | bigint | PK |
| `category_group` | enum | `'agriculture'`, `'infrastructure'`, `'social'`, `'economy'` |
| `slug` | string | Unique (e.g., `coffee-farmers`, `milk-farmers`, `roads`) |
| `icon` | string (nullable) | Heroicon name or emoji/SVG key |
| `title_en` / `title_sw` | string | Bilingual sector title |
| `summary_en` / `summary_sw` | text | Short card hook (2–3 lines) |
| `body_en` / `body_sw` | longText | Detailed manifesto commitment |
| `cover_image` | string (nullable) | Card & banner image path |
| `media_gallery` | json (nullable) | Optional array of `{type, path, caption}` |
| `is_featured` | boolean | Shown on Homepage featured cards (default `false`) |
| `views_count` | unsignedBigInteger | Tracks popular sectors (default `0`) |
| `sw_status` | enum | `'none'`, `'pending_ai'`, `'needs_review'`, `'approved'` |
| `sw_reviewed_by` | foreignId (nullable) | References `users.id` |
| `sw_reviewed_at` | timestamp (nullable) | Review timestamp |
| `sort_order` | integer | Default `0` |

## 6. `posts` (Modular Media-Rich Blog & Campaign Updates)
| Column | Type | Notes |
| :--- | :--- | :--- |
| `id` | bigint | PK |
| `sector_id` | foreignId (nullable) | References `sectors.id` (`nullOnDelete`) |
| `ward_id` | foreignId (nullable) | References `wards.id` (`nullOnDelete`) |
| `village_id` | foreignId (nullable) | References `villages.id` (`nullOnDelete`) |
| `slug` | string | Unique |
| `title_en` / `title_sw` | string | Bilingual headline |
| `excerpt_en` / `excerpt_sw` | text | Shown on blog cards |
| `card_media_type` | enum | `'image'`, `'video_file'`, `'video_embed'` (default `'image'`) |
| `featured_image` | string (nullable) | Main card/banner photo (also poster for video cards) |
| `featured_video` | string (nullable) | Optional MP4 path or YouTube URL for video cards |
| `content_blocks_en` | json | Repeatable blocks: `text`, `image`, `gallery`, `video_file`, `video_embed`, `quote` |
| `content_blocks_sw` | json (nullable) | Mirrored bilingual blocks for Swahili review |
| `is_featured` | boolean | Pin to top of Blog Hero/Featured row (default `false`) |
| `views_count` | unsignedBigInteger | Default `0` |
| `sw_status` | enum | `'none'`, `'pending_ai'`, `'needs_review'`, `'approved'` |
| `sw_reviewed_by` | foreignId (nullable) | References `users.id` |
| `sw_reviewed_at` | timestamp (nullable) | Review timestamp |
| `published_at` | timestamp (nullable) | Null = draft |

## 7. `projects` (Incumbent Before & After Showcase)
| Column | Type | Notes |
| :--- | :--- | :--- |
| `id` | bigint | PK |
| `sector_id` | foreignId | References `sectors.id` |
| `ward_id` | foreignId | References `wards.id` |
| `village_id` | foreignId (nullable) | Optional specific village (`villages.id`, `nullOnDelete`) |
| `title_en` / `title_sw` | string | Project name |
| `before_image` | string | Required "Before" photo path |
| `before_caption_en` / `_sw` | string (nullable) | e.g., "Impassable muddy stretch — 2023" |
| `after_image` | string | Required "After" photo path |
| `after_caption_en` / `_sw` | string (nullable) | e.g., "All-weather murram & culverts — 2025" |
| `summary_en` / `summary_sw` | text | Problem & intervention narrative |
| `impact_metric_en` / `_sw` | string (nullable) | e.g., "1,400 households connected" |
| `status` | enum | `'completed'`, `'ongoing'` |
| `completed_at` | date (nullable) | Completion date |
| `sw_status` | enum | `'none'`, `'pending_ai'`, `'needs_review'`, `'approved'` |
| `is_published` | boolean | Default `true` |
| `sort_order` | integer | Default `0` |

## 8. `citizen_views` (Private Public & Field-Captured Feedback)
| Column | Type | Notes |
| :--- | :--- | :--- |
| `id` | bigint | PK |
| `ward_id` | foreignId | References `wards.id` |
| `village_id` | foreignId (nullable) | References `villages.id` (`nullOnDelete`) |
| `custom_village_name` | string (nullable) | Fallback text if citizen's village isn't listed yet |
| `sector_id` | foreignId (nullable) | Null when citizen selects "Other" |
| `raw_custom_topic` | string (nullable) | Citizen's custom topic when `sector_id` is null |
| `ai_assigned_sector_id` | foreignId (nullable) | References `sectors.id` (mapped by AI) |
| `ai_suggested_cluster` | string (nullable) | New topic cluster name proposed by AI |
| `sentiment` | enum (nullable) | `'urgent'`, `'concern'`, `'suggestion'`, `'appreciation'` |
| `message` | text | Citizen's feedback/need |
| `citizen_name` | string (nullable) | **PII — never send to AI or expose publicly** |
| `phone` | string (nullable) | **PII — never send to AI or expose publicly** |
| `consent_given` | boolean | Default `false` |
| `captured_by` | foreignId (nullable) | Null if submitted online by citizen; `users.id` if logged by a field campaigner |
| `status` | enum | `'new'`, `'reviewed'`, `'actioned'`, `'archived'` |
| `internal_notes` | text (nullable) | Secretariat notes |

## 9. `interest_groups` (Grassroots CRM: Churches, Chamas, SACCOs, Schools, Clubs)
| Column | Type | Notes |
| :--- | :--- | :--- |
| `id` | bigint | PK |
| `ward_id` | foreignId | References `wards.id` |
| `village_id` | foreignId (nullable) | References `villages.id` (`nullOnDelete`) |
| `sector_id` | foreignId (nullable) | Optional link to `sectors.id` |
| `group_type` | enum | `'church'`, `'school'`, `'women_group'`, `'youth_group'`, `'men_group'`, `'widows_group'`, `'farmers_coop'`, `'boda_sacco'`, `'sports_club'`, `'other'` |
| `name` | string | e.g., "Kiganjo Catholic Women Association" |
| `estimated_members` | integer (nullable) | Approximate reach/membership size |
| `leader_name` | string (nullable) | Chairlady, Pastor, Principal, or Coordinator |
| `leader_role` | string (nullable) | e.g., "Chairperson", "Senior Pastor", "Secretary" |
| `leader_phone` | string (nullable) | **PII — never send to AI or expose publicly** |
| `support_level` | enum | `'strong'`, `'lean'`, `'undecided'`, `'needs_outreach'` (default `'undecided'`) |
| `core_needs` | text (nullable) | Ongoing group priorities & concerns |
| `notes` | text (nullable) | Internal secretariat context |
| `recorded_by` | foreignId (nullable) | References `users.id` (Campaigner who registered the group) |

## 10. `campaign_meetings` (Rallies, Barazas & Group Engagement Logs)
| Column | Type | Notes |
| :--- | :--- | :--- |
| `id` | bigint | PK |
| `ward_id` | foreignId | References `wards.id` |
| `village_id` | foreignId (nullable) | References `villages.id` (`nullOnDelete`) |
| `sector_id` | foreignId (nullable) | Primary sector focus (e.g., Coffee Farmers, Widows) |
| `interest_group_id` | foreignId (nullable) | Specific group met (`interest_groups.id`, `nullOnDelete`) |
| `meeting_type` | enum | `'rally'`, `'baraza'`, `'group_delegation'`, `'church_visit'`, `'school_visit'`, `'door_to_door'`, `'strategist_meeting'` |
| `title` | string | e.g., "Baraza with Widows & Elderly — Githakwa Village" |
| `venue` | string (nullable) | Specific market, school, or church venue |
| `meeting_date` | dateTime | When the meeting took place (or is scheduled) |
| `status` | enum | `'planned'`, `'completed'`, `'postponed'` |
| `estimated_attendance` | integer (nullable) | Headcount estimate |
| `key_discussions` | longText (nullable) | Summary of issues raised by residents/group |
| `commitments_made` | longText (nullable) | Promises/interventions pledged by the candidate |
| `next_visit_notes` | text (nullable) | Talking points & reminders for the next visit |
| `photos` | json (nullable) | Optional field photos from the meeting |
| `recorded_by` | foreignId (nullable) | References `users.id` (Leader, PA, or Field Campaigner) |

## 11. `meeting_action_items` (Follow-Up Todos for Next Visit)
| Column | Type | Notes |
| :--- | :--- | :--- |
| `id` | bigint | PK |
| `campaign_meeting_id` | foreignId | References `campaign_meetings.id` (`cascadeOnDelete`) |
| `ward_id` | foreignId | Denormalized for fast ward filtering (`wards.id`) |
| `village_id` | foreignId (nullable) | Denormalized for fast village filtering (`villages.id`, `nullOnDelete`) |
| `interest_group_id` | foreignId (nullable) | References `interest_groups.id` (`nullOnDelete`) |
| `task_title` | string | e.g., "Deliver 30 bags of fertilizer" or "Follow up bursary list" |
| `details` | text (nullable) | Specific quantities, contacts, or instructions |
| `assigned_to` | foreignId (nullable) | References `users.id` (PA or Coordinator responsible) |
| `due_date` | date (nullable) | Target completion date before next visit |
| `priority` | enum | `'high'`, `'medium'`, `'low'` (default `'medium'`) |
| `status` | enum | `'pending'`, `'in_progress'`, `'done'`, `'overdue'` (default `'pending'`) |
| `completed_at` | timestamp (nullable) | Timestamp when fulfilled |

## 12. `social_events` (Burials, Harambees & PA Urgent Envelope Radar)
| Column | Type | Notes |
| :--- | :--- | :--- |
| `id` | bigint | PK |
| `ward_id` | foreignId | References `wards.id` |
| `village_id` | foreignId (nullable) | References `villages.id` (`nullOnDelete`) |
| `interest_group_id` | foreignId (nullable) | Hosting church, school, or group if applicable |
| `event_type` | enum | `'burial'`, `'harambee'`, `'wedding'`, `'church_service'`, `'tournament'`, `'school_event'`, `'other'` |
| `title` | string | e.g., "Burial of Mzee Kamau (Village Elder)" or "St. Peter's Harambee" |
| `venue` | string (nullable) | Home, church, or ground location |
| `event_date` | dateTime | Date & time of event |
| `family_or_host_contact` | string (nullable) | Key family/committee contact (**PII — private**) |
| `urgency` | enum | `'critical'`, `'high'`, `'moderate'`, `'low'` (default `'moderate'`) |
| `expected_attendance` | enum | `'very_high'`, `'high'`, `'moderate'`, `'low'` (default `'moderate'`) |
| `is_vip_or_high_impact` | boolean | Flags prominent village elders/critical community harambees for PA Envelope alert (default `false`) |
| `candidate_action` | enum | `'must_attend'`, `'send_representative'`, `'send_contribution'`, `'condolence_message'`, `'monitor'` |
| `pledge_or_contribution` | string (nullable) | e.g., "Ksh 20,000 harambee pledge" or "Condolence envelope" |
| `is_resolved` | boolean | **Drives PA topbar Envelope badge count** (`false` = counts toward alert badge; `true` = resolved/cleared) |
| `resolved_by` | foreignId (nullable) | References `users.id` (PA or Leader who marked it resolved) |
| `resolved_at` | timestamp (nullable) | Timestamp when marked resolved |
| `reported_by` | foreignId (nullable) | References `users.id` (Campaigner who logged the event) |
| `notes` | text (nullable) | Sensitive family/local context for the candidate |

## 13. `translation_glossaries` & `speech_briefs`
- **`translation_glossaries`**: `id`, `term_en`, `preferred_sw`, `context_note` (nullable), `timestamps()`.
- **`speech_briefs`**: `id`, `ward_id` (nullable), `village_id` (nullable), `sector_id` (nullable), `target_group` (nullable), `language` (`'en'`, `'sw'`, `'bilingual'`), `top_issues_json` (json), `generated_speech` (longText), `created_by` (foreignId `users.id`), `timestamps()`.