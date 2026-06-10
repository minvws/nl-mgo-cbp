select exists (select 1 from pg_class c, pg_namespace n where n.nspname = 'public' and c.relname = 'migrations' and c.relkind in ('r', 'p') and n.oid = c.relnamespace);

create table "audit_logs" ("user_id" uuid null, "request" json null, "pii_request" text null, "created_at" timestamp(0) without time zone null, "event_code" integer not null, "action_code" varchar(3) null, "source" varchar(255) null, "allowed_admin_view" boolean null, "failed" boolean null, "failed_reason" text null);
