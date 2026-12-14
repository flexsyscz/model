SET client_encoding = 'UTF8';
SET TIME ZONE 'UTC';

DROP TABLE IF EXISTS "users";
DROP TABLE IF EXISTS "tags";

CREATE TABLE "tags" (
  "id" serial NOT NULL,
  "name" varchar(60) NOT NULL,
  PRIMARY KEY ("id")
);

CREATE TABLE "users" (
  "id" serial NOT NULL,
  "username" varchar(60) NOT NULL,
  "password" varchar(60) NOT NULL,
  "type" varchar(20) NOT NULL,
  "level" varchar(10) NULL,
  "profile" text NOT NULL,
  "metadata" text NOT NULL,
  "created_at" timestamp NOT NULL,
  "updated_at" timestamp NULL,
  PRIMARY KEY ("id")
);

INSERT INTO "users" ("username", "password", "type", "profile", "metadata", "created_at") VALUES
('john.doe', 'a94a8fe5ccb19ba61c4c0873d391e987982fbbd3', 'manager', '{"array": [1, 2, 3], "boolean": true, "color": "gold", "null": null, "number": 123, "object": {"a": "b", "c": "d"}, "string": "Hello World"}', 'a:3:{s:7:"created";s:16:"2020-10-28 12:04";s:7:"updated";s:16:"2020-11-01 11:21";s:5:"photo";N;}', '2020-10-28 12:04:00');
