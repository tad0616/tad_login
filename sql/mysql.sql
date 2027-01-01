CREATE TABLE `tad_login_random_pass` (
  `uname` varchar(100) NOT NULL DEFAULT '',
  `random_pass` varchar(255) NOT NULL DEFAULT '',
  `hashed_date` datetime DEFAULT NULL,
  PRIMARY KEY (`uname`),
  KEY `idx_hashed_date` (`hashed_date`)
) ENGINE=MyISAM;



CREATE TABLE `tad_login_config` (
  `config_id` smallint(5) unsigned NOT NULL auto_increment,
  `item` text NOT NULL,
  `kind` varchar(255) NOT NULL default '',
  `group_id` smallint(5) unsigned NOT NULL default 0,
  PRIMARY KEY (`config_id`)
) ENGINE=MyISAM ;

CREATE TABLE `tad_login_oauth` (
  `provider` varchar(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `sub` varchar(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `uid` int(10) unsigned NOT NULL,
  PRIMARY KEY (`provider`, `sub`),
  UNIQUE KEY `provider_uid` (`provider`, `uid`)
) ENGINE=MyISAM;
