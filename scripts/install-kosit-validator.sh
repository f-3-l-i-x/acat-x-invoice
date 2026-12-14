#!/usr/bin/env bash
# Installs the KoSIT validator and the XRechnung configuration into tools/kosit (ignored by git).
# test/XRechnung/KositValidationTest.php uses it; without it those tests are skipped.
#
# Needs curl, unzip and shasum or sha256sum. An existing installation is replaced only after the new one has been
# downloaded and verified.
set -euo pipefail

VALIDATOR_VERSION="1.6.3"
VALIDATOR_SHA256="799e64befca97d4080e03608c80b85dd5a5ecc5f4ae4f35d1116ec2855b9a7c9"
CONFIGURATION_RELEASE="v2026-08-31"
CONFIGURATION_FILE="xrechnung-3.0.2-validator-configuration-2026-08-31.zip"
CONFIGURATION_SHA256="2530cd107c414511c5d0462ec10f886910395abfca820db82e83d70bf01221a8"

root="$(CDPATH='' cd -- "$(dirname -- "$0")/.." >/dev/null && pwd -P)"
target="$root/tools/kosit"

if command -v sha256sum >/dev/null 2>&1; then
    hash() { sha256sum "$1" | cut -d ' ' -f 1; }
elif command -v shasum >/dev/null 2>&1; then
    hash() { shasum -a 256 "$1" | cut -d ' ' -f 1; }
else
    echo "Neither sha256sum nor shasum found." >&2
    exit 1
fi

verify() {
    local actual
    actual="$(hash "$1")"
    if [ "$actual" != "$2" ]; then
        echo "Checksum mismatch for $(basename "$1"): expected $2, got $actual" >&2
        exit 1
    fi
    echo "$(basename "$1"): OK"
}

mkdir -p "$root/tools"
tmp="$(mktemp -d "$root/tools/.kosit.XXXXXX")"
trap 'rm -rf "$tmp"' EXIT

jar="validator-${VALIDATOR_VERSION}-standalone.jar"
curl -fsSL -o "$tmp/$jar" \
    "https://github.com/itplr-kosit/validator/releases/download/v${VALIDATOR_VERSION}/${jar}"
curl -fsSL -o "$tmp/xrechnung-configuration.zip" \
    "https://github.com/itplr-kosit/validator-configuration-xrechnung/releases/download/${CONFIGURATION_RELEASE}/${CONFIGURATION_FILE}"

verify "$tmp/$jar" "$VALIDATOR_SHA256"
verify "$tmp/xrechnung-configuration.zip" "$CONFIGURATION_SHA256"

unzip -q "$tmp/xrechnung-configuration.zip" -d "$tmp/configuration"

rm -rf "$target"
mv "$tmp" "$target"
trap - EXIT
echo "Installed into $target"
