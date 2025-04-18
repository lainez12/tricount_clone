CREATE USER 'user'@'%' IDENTIFIED BY 'password';
GRANT ALL PRIVILEGES ON very_bad_split.* TO 'user'@'%';
FLUSH PRIVILEGES;
