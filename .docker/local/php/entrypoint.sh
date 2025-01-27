#!/bin/bash

# Change ownership and permissions of the folder
chown -R root:www-data /var/www/public/uploads/images
chmod -R 775 /var/www/public/uploads/images

# Execute the original command passed to the container
exec "$@"
