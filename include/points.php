<?php

class points
{

    function server_update_points($server)
    {
		$gres = new gres();
		$dbc = new dbc();
		$get = new get();
		
        global $no_ranking_cluster_dat, $no_rankings_user_dat;
        global $no_ranking_cluster, $no_ranking_users;

        $no_ranking_cluster = $no_ranking_cluster_dat['server' . $server];
        $no_ranking_users = $no_rankings_user_dat['server' . $server];

        $dbc->db_select($dbc->dbname($server));
        #db_try_query('UPDATE pcs SET credits=1000 WHERE credits<0');

        if (!is_writable('data/calc-time.dat'))
            die('Bitte dem Data-Ordner und allen Dateien und Unterordner darin die Linux-Rechte-Flags 0777 geben.');

        $get->put_file('data/calc-stat.dat', 'Berechnung von Server ' . $server . ' ...');

        ignore_user_abort(0);
        $clusters = array();
        $rank = array();

        // Alle Datens&auml;tze zurcksetzen,
        // damit es bei herrenlosen PCs keine falschen Anzeigen gibt:
        #db_query('UPDATE pcs SET owner_name=\'\', owner_points=0, owner_cluster=0, owner_cluster_code=\'\';');

        $current = 0;
        $u_result = $dbc->db_query('SELECT * FROM users WHERE calcrank=\'yes\' ORDER BY id ASC;');
        $total = db_num_rows($u_result);
        while ($user = db_fetch_assoc($u_result))
        {
            $current++;
            $upoints = 0;
            if ($current % 100 == 0)
                $get->put_file('data/calc-stat.dat', 'Berechnung von Server ' . $server .
                    ' ... ' . $current . ' / ' . $total);

            $pc_result = $dbc->db_query('SELECT * FROM pcs WHERE owner=\'' . $user['id'] . '\';');
            #put_file('data/calc-debug.dat','User: '.$user['id']);
            $pc_cnt = db_num_rows($pc_result);
            #put_file('data/calc-debug.dat',$user['id'].' while start\n');
            while ($pc = db_fetch_assoc($pc_result))
            {
                $gres->processupgrades($pc);
                #put_file('data/calc-debug.dat',$user['id'].' prozupgrades done\n');
                $pcpoints = $get->get_pcpoints($pc, 'bydata');
                $dbc->db_query('UPDATE pcs SET points=\'' . $pcpoints . '\' WHERE id=\'' . $pc['id'] .
                    '\';');
                $upoints += $pcpoints;
                #put_file('data/calc-debug.dat',$user['id'].' rest auch\n');
            }
            #put_file('data/calc-debug.dat',$user['id'].' while weg');

            #reset($pcs);
            #foreach($pcs As $pcid):
            #$sql='UPDATE pcs SET owner_points=$upoints,owner_name=\''.db_escape($user['name']).'\' ';
            #$cluster=getcluster($user[cluster]);
            #if($cluster!==false) {
            #  $sql.=',owner_cluster='.db_escape($cluster['id']).', owner_cluster_code=\''.db_escape($cluster['code']).'\' ';
            #}
            #$sql.='WHERE id=\''.$pcid.'\'';
            #db_query($sql);
            #endforeach;

            $c = $user['cluster'];
            if ($c != '' && $c != 0)
            {
                #$r=db_query('SELECT id FROM clusters WHERE id=\''.db_escape($c).'\' LIMIT 1');
                #if(db_num_rows($r)>0) {
                if (!isset($clusters['c' . $c]))
                    $clusters['c' . $c] = array('points' => 0, 'members' => 0, 'pcs' => 0);
                $clusters['c' . $c]['points'] += $upoints;
                $clusters['c' . $c]['members'] += 1;
                $clusters['c' . $c]['pcs'] += $pc_cnt;
                #}
            }

            if ($gres->is_noranKINGuser($user['id']) == false)
            {
                $rank[$user['id'] . ';' . $user['name'] . ';' . $user['cluster']] = $upoints;
            } else
            {
                $dbc->db_query('UPDATE users SET points=\'' . $upoints . '\',`rank`=\'0\' WHERE id=\'' .
                    $user['id'] . '\';');
            }
        }

        #$pcinfo=gettableinfo('pcs',dbname($server));
        #put_file('data/_server'.$server.'/pc-count.dat', $pcinfo[Rows]);
        $get->put_file('data/_server' . $server . '/user-count.dat', db_num_rows($u_result));

        ignore_user_abort(0);
        $get->put_file('data/calc-stat.dat', 'Berechnung von Server ' . $server .
            ' ... Berechnung abgeschlossen: Schreiben in DB ...');

        arsort($rank);
        $dbc->db_query('TRUNCATE TABLE rank_users'); # Tabelle leeren
        #$platz=0;
        foreach ($rank as $dat => $points)
        {
            #$platz++;
            $dat = explode(';', $dat);
            $dat[2] = (int)$dat[2];
            $dbc->db_query('INSERT INTO rank_users VALUES(0, \'' . $dat[0] . '\', \'' . $dat[1] .
                '\', ' . $points . ', \'' . $dat[2] . '\');');
            $dbc->db_query('UPDATE users SET points=' . $points . ', `rank`=' .
                db_insert_id() . ' WHERE id=' . $dat[0] . ' LIMIT 1;');
        }

        #put_file('data/_server'.$server.'/rank-user-count.dat', count($rank));

        $dbc->db_query('TRUNCATE TABLE rank_clusters;'); # Tabelle leeren

        $b = array();
        foreach ($clusters as $bez => $val)
        {
            $b[$bez] = $clusters[$bez]['points'];
        }

        arsort($b);
        $c = array();
        foreach ($b as $bez => $val)
        {
            $c[$bez]['points'] = $val;
            $c[$bez]['pcs'] = $clusters[$bez]['pcs'];
            $c[$bez]['members'] = $clusters[$bez]['members'];
        }

        foreach ($c as $bez => $dat)
        {
            $bez = substr($bez, 1);
            $av_p = round($dat['points'] / $dat['members'], 2);
            $av_pcs = round($dat['pcs'] / $dat['members'], 2);

            // SUCCESS RATE CALCULATION START
            $cluster = $get->get_cluster($bez);

            $total = $cluster['srate_total_cnt'];
            $scnt = $cluster['srate_success_cnt'];
            $ncnt = $cluster['srate_noticed_cnt'];
            if ($total > 0)
            {

                $psucceeded = $scnt * 100 / $total;
                $pnoticed = $ncnt * 100 / $total;

                // Erfolg ist gut und zählt 75%
                // Bemerkt ist schlecht (deshalb 100-$pnoticed) und zählt 25%
                $srate = $psucceeded * 0.75 + (100 - $pnoticed) * 0.25;
            } else
                $srate = 0;
            // SUCCESS RATE CALCULATION END

            if ($bez != $no_ranking_cluster)
                $dbc->db_query('INSERT INTO rank_clusters VALUES(0,\'' . db_escape($bez) .
                    '\',\'' . $dat['members'] . '\',\'' . $dat['points'] . '\',\'' . $av_p . '\',\'' .
                    $dat['pcs'] . '\',\'' . $av_pcs . '\',\'' . $srate . '\');');
            $dbc->db_query('UPDATE clusters SET points=\'' . $dat['points'] . '\',`rank`=\'' .
                db_insert_id() . '\' WHERE id=\'' . db_escape($bez) . '\' LIMIT 1;');
        }

        $get->put_file('data/calc-stat.dat', 'Gleich fertig!!!');

        $gres->cleardir('data/_server' . $server . '/usrimgs');

    }
}
?>