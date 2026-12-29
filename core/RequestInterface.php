<?php

namespace AnuCrud;

interface RequestInterface {
    public function getServerValue($name, $default = null);

    public function getUrlQueryParams();

    public function getBody();

    public function hasValidBody();
    
    public function getFiles();
}

?>
