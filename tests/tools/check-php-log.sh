#!/bin/sh
# Fails when the web server logged PHP errors, warnings or deprecations.
# Usage: docker compose logs app | tests/tools/check-php-log.sh
found=$(grep -E "PHP (Warning|Notice|Deprecated|Fatal error|Parse error)" || true)
if [ -n "$found" ]; then
  echo "PHP reported problems:"
  echo "$found" | sed -E 's/^.*(PHP (Warning|Notice|Deprecated|Fatal error|Parse error))/\1/; s/, referer:.*//' | sort | uniq -c | sort -rn
  exit 1
fi
echo "No PHP errors, warnings or deprecations in the server log."
