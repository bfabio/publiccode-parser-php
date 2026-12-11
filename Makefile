LIBRARY_NAME=libpubliccode-parser

LIB_DIR=lib

PLATFORM ?= $(shell go env GOOS)-$(shell go env GOARCH)
LIBPUBLICCODE = github.com/publiccodeyml/libpubliccode/v5
LIBPUBLICCODE_VERSION = $(shell go list -C go-src -m -f '{{.Version}}' $(LIBPUBLICCODE))
FIXTURES_DIR = tests/fixtures/testdata

.PHONY: all build-all build-linux-amd64 build-linux-arm64 build-darwin-arm64 clean test cli fixtures

all: build-all

# Build all platform variants
build-all: build-linux-amd64 build-linux-arm64 build-darwin-arm64
	@echo "All platforms built successfully"

build-linux-amd64:
	mkdir -p $(LIB_DIR)
	cd go-src && GOOS=linux GOARCH=amd64 CGO_ENABLED=1 go build -buildmode=c-shared -o ../$(LIB_DIR)/$(LIBRARY_NAME)-linux-amd64.so publiccode-parser-wrapper.go
	@echo "Built Linux AMD64"

build-linux-arm64:
	mkdir -p $(LIB_DIR)
	cd go-src && GOOS=linux GOARCH=arm64 CGO_ENABLED=1 CC=aarch64-linux-gnu-gcc go build -buildmode=c-shared -o ../$(LIB_DIR)/$(LIBRARY_NAME)-linux-arm64.so publiccode-parser-wrapper.go
	@echo "Built Linux ARM64"

build-darwin-arm64:
	mkdir -p $(LIB_DIR)
	cd go-src && GOOS=darwin GOARCH=arm64 CGO_ENABLED=1 go build -buildmode=c-shared -o ../$(LIB_DIR)/$(LIBRARY_NAME)-darwin-arm64.dylib publiccode-parser-wrapper.go
	@echo "Built macOS ARM64"

# Run the test suite against the library built for this machine
test: build-$(PLATFORM) cli fixtures vendor/autoload.php
	PATH="$(CURDIR)/bin:$$PATH" composer run test

# Reference CLI the golden files tests compare against
cli:
	mkdir -p bin
	go build -C go-src -o ../bin/publiccode-parser $(LIBPUBLICCODE)/publiccode-parser

# Test data of the libpubliccode version in go-src/go.mod
fixtures:
	@if [ "$$(cat $(FIXTURES_DIR)/VERSION 2>/dev/null)" != "$(LIBPUBLICCODE_VERSION)" ]; then \
		set -e; \
		tmp=$$(mktemp -d); \
		git clone --depth 1 --branch $(LIBPUBLICCODE_VERSION) https://github.com/publiccodeyml/libpubliccode.git "$$tmp"; \
		find $(FIXTURES_DIR) -mindepth 1 -maxdepth 1 ! -name README -exec rm -rf {} +; \
		mv "$$tmp"/testdata/* $(FIXTURES_DIR)/; \
		rm -rf "$$tmp"; \
		echo $(LIBPUBLICCODE_VERSION) > $(FIXTURES_DIR)/VERSION; \
	fi

vendor/autoload.php: composer.json composer.lock
	composer install --prefer-dist --no-interaction

clean:
	go clean
	rm -rf $(LIB_DIR) bin
