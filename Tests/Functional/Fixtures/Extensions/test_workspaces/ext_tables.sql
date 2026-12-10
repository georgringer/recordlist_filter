CREATE TABLE tx_testworkspaces_topic (
	title varchar(255) DEFAULT '' NOT NULL
);

CREATE TABLE tx_testworkspaces_record (
	name varchar(255) DEFAULT '' NOT NULL,
	title varchar(255) DEFAULT '' NOT NULL,
	topic int(11) DEFAULT '0' NOT NULL,
	topics varchar(255) DEFAULT '' NOT NULL,
	categories int(11) DEFAULT '0' NOT NULL,
	children int(11) DEFAULT '0' NOT NULL
);

CREATE TABLE tx_testworkspaces_child (
	title varchar(255) DEFAULT '' NOT NULL,
	parent int(11) DEFAULT '0' NOT NULL
);
