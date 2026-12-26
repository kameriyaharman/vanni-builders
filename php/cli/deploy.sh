#!/bin/bash
# Cron job on the server: brings the live site to the newest commit of its branch and logs each change.
# main() is read completely before it runs, so an update may safely replace this file.
main() {
  cd "$(dirname "$0")/../.." || exit 1
  local git=/usr/local/cpanel/3rdparty/bin/git old error
  [ -x "$git" ] || git=git
  old=$("$git" rev-parse HEAD)
  # The host limits processes per account, so a busy moment can make one try fail.
  for wait in 20 40 0; do
    if error=$("$git" -c http.version=HTTP/1.1 pull -q --ff-only origin bigrock 2>&1); then
      [ "$old" = "$("$git" rev-parse HEAD)" ] || echo "$(date '+%F %T') live: $("$git" log -1 --format='%h %s')"
      exit 0
    fi
    sleep "$wait"
  done
  echo "$(date '+%F %T') update failed: $error"
  exit 1
}
main "$@"
