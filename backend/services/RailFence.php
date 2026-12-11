<?php
final class RailFence {
 public static function encrypt(string $text,int $rails): string { if($rails<2||$rails>=strlen($text))return $text;$rows=array_fill(0,$rails,'');$r=0;$d=1;foreach(str_split($text) as $c){$rows[$r].=$c;if($r===0)$d=1;elseif($r===$rails-1)$d=-1;$r+=$d;}return implode('',$rows); }
 public static function decrypt(string $cipher,int $rails): string { $n=strlen($cipher);if($rails<2||$rails>=$n)return $cipher;$pat=[];$r=0;$d=1;for($i=0;$i<$n;$i++){$pat[]=$r;if($r===0)$d=1;elseif($r===$rails-1)$d=-1;$r+=$d;}$counts=array_fill(0,$rails,0);foreach($pat as $x)$counts[$x]++;$chunks=[];$p=0;foreach($counts as $c){$chunks[]=str_split(substr($cipher,$p,$c));$p+=$c;}$idx=array_fill(0,$rails,0);$out='';foreach($pat as $x)$out.=$chunks[$x][$idx[$x]++];return $out; }
}