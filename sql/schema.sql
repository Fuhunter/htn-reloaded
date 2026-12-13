CREATE TABLE `abooks_entrys` (
  `id` mediumint(8) unsigned NOT NULL auto_increment,
  `user` smallint(5) unsigned NOT NULL default '0',
  `remote_user` smallint(5) unsigned NOT NULL default '0',
  `group` enum('1','2','3','4') NOT NULL default '1',
  PRIMARY KEY  (`id`),
  KEY `user` (`user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE `attacks` (
  `id` bigint(20) NOT NULL auto_increment,
  `from_pc` smallint(6) NOT NULL default '0',
  `from_usr` smallint(6) NOT NULL default '0',
  `from_cluster` int(11) NOT NULL default '0',
  `to_pc` smallint(6) NOT NULL default '0',
  `to_usr` smallint(6) NOT NULL default '0',
  `to_cluster` int(11) NOT NULL default '0',
  `type` enum('block','hijack','scan','smash','trojan') NOT NULL default 'block',
  `option` enum('cpu','deactivate','defacement','firewall','sdk','transfer') NOT NULL default 'cpu',
  `success` tinyint(1) NOT NULL default '0',
  `noticed` tinyint(1) NOT NULL default '0',
  `time` int(11) NOT NULL default '0',
  `payload` varchar(255) NOT NULL default '',
  PRIMARY KEY  (`id`),
  KEY `from_cluster` (`from_cluster`),
  KEY `to_cluster` (`to_cluster`),
  KEY `success` (`success`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE `cboards` (
  `cluster` smallint(6) NOT NULL default '0',
  `thread` int(9) NOT NULL auto_increment,
  `relative` int(9) NOT NULL default '0',
  `user` smallint(6) NOT NULL default '0',
  `user_name` tinytext,
  `user_cstat` smallint(6) NOT NULL default '0',
  `time` int(11) NOT NULL default '0',
  `subject` tinytext,
  `content` text,
  `box` tinyint(4) NOT NULL default '0',
  PRIMARY KEY  (`thread`),
  KEY `cluster` (`cluster`),
  KEY `thread` (`thread`),
  KEY `relative` (`relative`),
  KEY `box` (`box`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE `clusters` (
  `id` int(6) NOT NULL auto_increment,
  `name` varchar(50) default NULL,
  `code` varchar(16) default NULL,
  `events` text,
  `tax` int(11) NOT NULL default '1',
  `money` bigint(20) NOT NULL default '0',
  `infotext` text,
  `points` int(9) NOT NULL default '0',
  `logofile` tinytext,
  `homepage` tinytext,
  `box1` varchar(50) default 'Wichtig',
  `box2` varchar(50) default 'Allgemein',
  `box3` varchar(50) default 'Alte Beitr&auml;ge',
  `acceptnew` char(3) default 'yes',
  `rank` smallint(6) NOT NULL default '0',
  `notice` text,
  `srate_total_cnt` int(11) NOT NULL default '0',
  `srate_success_cnt` int(11) NOT NULL default '0',
  `srate_noticed_cnt` int(11) NOT NULL default '0',
  PRIMARY KEY  (`id`),
  KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE `cl_pacts` (
  `cluster` smallint(6) NOT NULL default '0',
  `convent` tinyint(4) NOT NULL default '0',
  `partner` smallint(6) NOT NULL default '0',
  KEY `cluster` (`cluster`),
  KEY `partner` (`partner`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE `cl_reqs` (
  `user` smallint(6) NOT NULL default '0',
  `cluster` smallint(6) NOT NULL default '0',
  `comment` text,
  `dealed` char(3) default 'no',
  KEY `cluster` (`cluster`),
  KEY `dealed` (`dealed`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE `da_participants` (
  `relative` int(11) NOT NULL default '0',
  `pc` smallint(6) NOT NULL default '0',
  `ip` varchar(7) NOT NULL default '',
  `owner` smallint(6) NOT NULL default '0',
  `owner_name` varchar(40) NOT NULL default '',
  KEY `relative` (`relative`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE `distr_attacks` (
  `id` smallint(6) NOT NULL auto_increment,
  `cluster` smallint(6) NOT NULL default '0',
  `initiator_pc` smallint(6) NOT NULL default '0',
  `initiator_usr` smallint(6) NOT NULL default '0',
  `target` smallint(6) NOT NULL default '0',
  `item` enum('av','cpu','fw') NOT NULL default 'av',
  PRIMARY KEY  (`id`),
  KEY `cluster` (`cluster`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE `logins` (
  `id` bigint(20) NOT NULL auto_increment,
  `ip` varchar(64) NOT NULL default '',
  `usr_id` smallint(6) NOT NULL default '0',
  `time` int(11) NOT NULL default '0',
  `user_agent` varchar(255) NOT NULL default '',
  PRIMARY KEY  (`id`),
  KEY `usr_id` (`usr_id`),
  KEY `ip` (`ip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE `logs` (
  `id` bigint(20) NOT NULL auto_increment,
  `type` enum('other','worm_clmoney','worm_blockpc','worm_pcsendmoney','delcluster','deluser','lockuser','badlogin','chclinfo','qubug','adminedit') NOT NULL default 'other',
  `usr_id` smallint(6) NOT NULL default '0',
  `payload` tinytext NOT NULL,
  PRIMARY KEY  (`id`),
  KEY `usr_id` (`usr_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE `mails` (
  `mail` bigint(20) NOT NULL auto_increment,
  `user` smallint(6) NOT NULL default '0',
  `user2` smallint(6) NOT NULL default '0',
  `user2_name` tinytext NOT NULL,
  `time` int(11) NOT NULL default '0',
  `subject` tinytext,
  `text` text,
  `box` char(3) default NULL,
  `xread` char(3) default NULL,
  PRIMARY KEY  (`mail`),
  KEY `user` (`user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE `news` (
  `id` mediumint(8) unsigned NOT NULL auto_increment,
  `titel` varchar(60) NOT NULL,
  `news` varchar(250) NOT NULL,
  `Datum` timestamp NOT NULL default CURRENT_TIMESTAMP,
  PRIMARY KEY  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE `pcs` (
  `id` smallint(6) NOT NULL auto_increment,
  `name` tinytext,
  `ip` varchar(7) default NULL,
  `owner` smallint(6) NOT NULL default '0',
  `owner_name` tinytext,
  `owner_points` int(11) NOT NULL default '0',
  `owner_cluster` smallint(6) NOT NULL default '0',
  `owner_cluster_code` tinytext,
  `cpu` varchar(4) NOT NULL default '',
  `ram` tinyint(4) NOT NULL default '0',
  `lan` varchar(4) default NULL,
  `mm` varchar(4) default NULL,
  `bb` varchar(4) default NULL,
  `ads` char(1) default NULL,
  `dialer` char(1) default NULL,
  `auctions` char(1) default NULL,
  `bankhack` char(1) default NULL,
  `fw` varchar(4) default NULL,
  `mk` varchar(4) default NULL,
  `av` varchar(4) default NULL,
  `ids` varchar(4) default NULL,
  `ips` varchar(4) default NULL,
  `rh` varchar(4) default NULL,
  `sdk` varchar(4) default NULL,
  `trojan` varchar(4) default NULL,
  `credits` int(11) NOT NULL default '0',
  `lmupd` int(11) NOT NULL default '0',
  `country` enum('afghanistan','antarktis','antigua','argentinien','australien','austria','brasilien','china','deutschland','egypt','england','finnland','frankreich','griechenland','groenland','indien','irak','iran','irland','island','italien','japan','kanada','kuba','lybien','madagaskar','mexico','monaco','namibia','neuseeland','nordkorea','pakistan','peru','portugal','quatar','russland','saudi-arabien','schweden','schweiz','sierraleone','spanien','suedafrika','thailand','tuerkei','usa','vanuatu','vietnam','marlboro','atlantis','myth') NOT NULL default 'myth',
  `points` mediumint(8) unsigned NOT NULL default '0',
  `la` int(11) NOT NULL default '0',
  `buildstat` tinytext,
  `di` varchar(10) default NULL,
  `dt` int(11) NOT NULL default '0',
  `lrh` int(11) NOT NULL default '0',
  `blocked` int(11) NOT NULL default '0',
  `upgrcode` varchar(32) NOT NULL default '',
  PRIMARY KEY  (`id`),
  KEY `ip` (`ip`),
  KEY `owner` (`owner`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE `rank_clusters` (
  `platz` smallint(6) NOT NULL auto_increment,
  `cluster` smallint(6) NOT NULL default '0',
  `members` tinyint(4) NOT NULL default '0',
  `points` int(11) NOT NULL default '0',
  `av_points` float NOT NULL default '0',
  `pcs` mediumint(9) NOT NULL default '0',
  `av_pcs` float NOT NULL default '0',
  `success_rate` float NOT NULL default '0',
  PRIMARY KEY  (`platz`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE `rank_users` (
  `platz` smallint(6) NOT NULL auto_increment,
  `id` smallint(6) NOT NULL default '0',
  `name` varchar(50) default NULL,
  `points` int(11) NOT NULL default '0',
  `cluster` smallint(6) NOT NULL default '0',
  PRIMARY KEY  (`platz`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE `setting` (
  `setting_id` int(11) NOT NULL auto_increment,
  `name` varchar(50) NOT NULL,
  `value` varchar(50) NOT NULL,
  PRIMARY KEY  (`setting_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE `sysmsgs` (
  `msg` int(11) NOT NULL auto_increment,
  `user` smallint(6) NOT NULL default '0',
  `time` int(11) NOT NULL default '0',
  `text` text,
  `xread` char(3) default NULL,
  PRIMARY KEY  (`msg`),
  KEY `user` (`user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE `transfers` (
  `from_id` smallint(6) NOT NULL default '0',
  `from_type` enum('cluster','user') NOT NULL default 'cluster',
  `from_usr` smallint(6) NOT NULL default '0',
  `to_id` smallint(6) NOT NULL default '0',
  `to_type` enum('cluster','user') NOT NULL default 'cluster',
  `to_usr` smallint(6) NOT NULL default '0',
  `credits` bigint(11) NOT NULL default '0',
  `time` int(11) NOT NULL default '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE `upgrades` (
  `id` bigint(20) NOT NULL auto_increment,
  `pc` smallint(6) NOT NULL default '0',
  `start` int(11) NOT NULL default '0',
  `end` int(11) NOT NULL default '0',
  `item` varchar(10) NOT NULL default '',
  `uniqueid` varchar(32) NOT NULL default '',
  PRIMARY KEY  (`id`),
  UNIQUE KEY `uniqueid` (`uniqueid`),
  KEY `pc` (`pc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE `users` (
  `id` smallint(6) NOT NULL auto_increment,
  `name` varchar(40) default NULL,
  `email` varchar(50) default NULL,
  `password` varchar(255) NOT NULL default '',
  `pcs` text,
  `gender` enum('m','w','x') NOT NULL default 'x',
  `birthday` varchar(10) default '0.0.0',
  `stat` smallint(6) NOT NULL default '1',
  `liu` int(11) NOT NULL default '0',
  `lic` int(11) NOT NULL default '0',
  `clusterstat` smallint(6) NOT NULL default '0',
  `homepage` tinytext,
  `infotext` text,
  `wohnort` tinytext,
  `la` int(11) NOT NULL default '0',
  `ads` enum('no','yes') NOT NULL default 'yes',
  `bigacc` enum('no','yes') NOT NULL default 'no',
  `usessl` enum('no','yes') NOT NULL default 'no',
  `enable_usrimg` enum('yes','no') NOT NULL default 'no',
  `usrimg_fmt` enum('points','ranking','points ranking','cluster points','cluster ranking','cluster points ranking') NOT NULL default 'cluster points ranking',
  `noipcheck` enum('no','yes') NOT NULL default 'no',
  `newmail` tinyint(4) NOT NULL default '0',
  `lastmail` int(11) NOT NULL default '0',
  `points` int(11) NOT NULL default '0',
  `sig_mails` tinytext,
  `sig_board` tinytext,
  `cluster` int(6) NOT NULL default '0',
  `cm` varchar(6) default NULL,
  `login_time` int(11) NOT NULL default '0',
  `sid` varchar(32) default NULL,
  `sid_ip` varchar(128) default NULL,
  `sid_pc` smallint(6) NOT NULL default '0',
  `sid_lastcall` int(10) NOT NULL default '0',
  `locked` enum('no','yes') NOT NULL default 'no',
  `locked_till` int(11) NOT NULL default '0',
  `locked_by` varchar(255) NOT NULL default '',
  `locked_reason` varchar(255) NOT NULL default '',
  `stylesheet` enum('anti-ie','crystal','standard','konsole','modern','modern-ie') NOT NULL default 'crystal',
  `inbox_full` tinytext,
  `avatar` tinytext,
  `rank` smallint(6) NOT NULL default '0',
  `da_avail` enum('no','yes') NOT NULL default 'no',
  `acode` varchar(16) default NULL,
  `tcode` varchar(16) default NULL,
  `pcview_ext` enum('yes','no') NOT NULL default 'yes',
  `pcview_sorttype` enum('','name ASC','points ASC','country ASC','lrh ASC') NOT NULL default '',
  `calcrank` enum('yes','no') NOT NULL default 'yes',
  `last_verified` int(11) NOT NULL default '0',
  `verifyimg` smallint(6) NOT NULL default '0',
  `extacc_id` varchar(255) NOT NULL default '',
  `level` int(11) NOT NULL default '0',
  `lang` varchar(3) NOT NULL default 'de',
  PRIMARY KEY  (`id`),
  UNIQUE KEY `name_2` (`name`),
  KEY `name` (`name`),
  KEY `sid` (`sid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE `verifyimgs` (
  `id` smallint(6) NOT NULL default '0',
  `chars` char(3) NOT NULL default '',
  KEY `id` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
