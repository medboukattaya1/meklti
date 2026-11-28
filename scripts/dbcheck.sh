#!/bin/bash
mysql -udb -pdb db -e "SELECT version();"
mysql -udb -pdb db -e "INSERT INTO users (id, data) VALUES ('probe2', JSON_OBJECT());" 2>&1
mysql -udb -pdb db -e "SELECT COUNT(*) c FROM users;"
