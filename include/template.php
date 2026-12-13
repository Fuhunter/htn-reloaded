<?php 
/***
* Template Klasse
* @version 1.1 
* @author Splasch
**/ 
class Template
{
   protected $template;  /* Template Inhalt */ 
   protected $templateDir;	// Der Ordner in dem sich die Template-Dateien befinden.
   
/**
* Klassen aufruf - Lade Template file von $path
* @param Str $path
*/
public function __construct($path = '')
{
 if (file_exists($path) == false)
  {
   throw new Exception ('Template File nicht gefunden path: `' . $path . '`');
  }
 if ($tpl = file_get_contents($path))
  {
    $this->templateDir = dirname($path) . DIRECTORY_SEPARATOR;
    $this->replace($tpl); 
  }
}

/**
* replace() - Ersetzt platzhalter für includierte Files und Kommentaren
* @param Str $str enthält der Template
* @return String
*/
protected function replace($str)
{
 $pattern = '/\{include="(.*?)"\}/is';
 $liste = '';
 // Includes ersetzen ( {include="..."} ), auch verschachtelte
 while (preg_match($pattern, $str))
 {
  $str = preg_replace_callback($pattern, function ($m) use (&$liste) {
   $file = $this->templateDir . $m[1] . '.tpl';
   $liste .= $file . ', ';
   if (!is_file($file))
   {
    throw new Exception('Template File nicht gefunden path: "' . $file . '" (Ladereihenfolge: ' . $liste . ')');
   }
   return file_get_contents($file);
  }, $str);
 }
 // Kommentare löschen
 $str = preg_replace('/\{\*.*?\*\}/s', '', $str);

 $this->template = $str;
 return $str;
}

/**
* __set() - Ersetze den Platzhalter mit dem Inhalt der Variable $replacement
* @param Str $placeholder
* @param Str $replacement
*/
public function __set($placeholder, $replacement)
{
 $this->template = str_replace('{$' . $placeholder . '}', $replacement, $this->template);
 # Wenn Include im Template ist neu Parsen
 if (preg_match('/\{include="(.*?)"\}/is', $this->template))
 {
  $this->replace($this->template);
 }
}

/**
* Ersetze Sprachkonstante Variablen mit einen Text
* @param array $lang
*/
function replaceLanguage($lang)
{
 $this->template = preg_replace_callback('/\{L_(.*?)\}/is', function ($m) use ($lang) {
  return $lang[strtolower($m[1])] ?? '';
 }, $this->template);
 $this->replace($this->template);
}

/**
* getTpl() - Gibt den Template Inhalt zurück
* @return String
*/
public function getTpl()
{
  return $this->template;
}

} // Klasse ende
?>  