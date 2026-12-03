// controllers/clientController.js
// ==============================
// Client Controller with QR & Pairing Code Support
// ==============================

import { BaileysClientManager } from "../classes/BaileysClientManager.js";
import { updateStatusInLaravel } from "../utils/helpers.js";
import fs from "fs-extra";
import path from "path";
import { fileURLToPath } from "url";

/**
 * Initialize client with QR code
 */
export async function initializeClient(req, res, app) {
  const phoneNumber = req.params.phoneNumber;
  
  try {

    
    // Check if client already exists and is ready
    const existingClient = app.locals.clients[phoneNumber];
    if (existingClient && app.locals.client_ready[phoneNumber]) {

      return res.json({
        message: "Client already ready",
        qr: null,
        status: "connected"
      });
    }
    
    // Check connection lock
    if (app.locals.connectionLocks[phoneNumber]) {
      const lockTime = app.locals.connectionLocks[phoneNumber];
      const timeSinceLock = Date.now() - lockTime;
      
      if (timeSinceLock < 60000) { // 1 minute lock

        return res.status(429).json({
          error: "Connection in progress. Please wait."
        });
      } else {
        // Lock expired, remove it
        delete app.locals.connectionLocks[phoneNumber];
      }
    }
    
    // Set connection lock
    app.locals.connectionLocks[phoneNumber] = Date.now();
    
    // Initialize or get client manager.
    //
    // Reconnect / regenerate-QR must behave EXACTLY like a fresh "Add device".
    // The only difference between the two was that reconnect REUSED the old
    // in-memory manager (with its dead socket, stale flags and old QR), so the
    // QR shown belonged to a dead socket and scanning it never linked. Fix:
    // if the device is NOT currently connected, throw the old manager away and
    // build a brand-new one — the identical path Add device takes. A genuinely
    // connected device is left alone (handled below as "already ready").
    let clientManager = app.locals.clientManagers[phoneNumber];

    if (clientManager && !app.locals.client_ready[phoneNumber]) {
      console.log(`[${phoneNumber}] [QR] reconnect → discarding old manager, rebuilding fresh (same as Add device)`);
      try { await clientManager.resetForFreshAuth(); } catch (e) {}
      if (clientManager.healthTimer)    { clearInterval(clientManager.healthTimer);    clientManager.healthTimer = null; }
      if (clientManager.reconnectTimer) { clearTimeout(clientManager.reconnectTimer);  clientManager.reconnectTimer = null; }
      delete app.locals.clientManagers[phoneNumber];
      delete app.locals.clients[phoneNumber];
      app.locals.client_ready[phoneNumber] = false;
      clientManager = null;
    }

    if (!clientManager) {
      clientManager = new BaileysClientManager(
        phoneNumber,
        app.locals,
        app.locals.appDomainName
      );
      app.locals.clientManagers[phoneNumber] = clientManager;
    }

    // Start client. Per-number proxy / IP isolation is resolved INSIDE start()
    // → loadProxy() fetches the device's proxy from Laravel (DB = source of
    // truth, always fresh) and fail-closes if it's unreachable.
    await clientManager.start();

    // Wait for QR code to be generated
    const maxWaitTime = 30000; // 30 seconds
    const startTime = Date.now();
    
    while (!clientManager.qrCode && (Date.now() - startTime) < maxWaitTime) {
      await new Promise(resolve => setTimeout(resolve, 500));
      
      // Check if client became ready (already connected)
      if (app.locals.client_ready[phoneNumber]) {

        return res.json({
          message: "Client already ready",
          qr: null,
          status: "connected"
        });
      }
    }
    
    if (clientManager.qrCode) {

      res.json({
        qr: clientManager.qrCode,
        message: "QR code generated",
        status: "qr_ready"
      });
    } else {
      throw new Error("QR code not generated within timeout");
    }
    
  } catch (error) {

    
    // Remove connection lock on error
    delete app.locals.connectionLocks[phoneNumber];
    
    res.status(500).json({
      error: "Failed to initialize client",
      details: error.message
    });
  }
}

/**
 * Get pairing code for device connection
 */
export async function getPairingCode(req, res, app) {
  const phoneNumber = req.params.phoneNumber;
  
  try {

    
    // Check if client already exists and is ready
    const existingClient = app.locals.clients[phoneNumber];
    if (existingClient && app.locals.client_ready[phoneNumber]) {

      return res.json({
        success: false,
        message: "Client already ready",
        already_connected: true
      });
    }
    
    // Check connection lock
    if (app.locals.connectionLocks[phoneNumber]) {
      const lockTime = app.locals.connectionLocks[phoneNumber];
      const timeSinceLock = Date.now() - lockTime;
      
      if (timeSinceLock < 60000) { // 1 minute lock

        return res.status(429).json({
          success: false,
          error: "Connection in progress. Please wait."
        });
      } else {
        // Lock expired, remove it
        delete app.locals.connectionLocks[phoneNumber];
      }
    }
    
    // Set connection lock
    app.locals.connectionLocks[phoneNumber] = Date.now();
    
    // Initialize or get client manager
    let clientManager = app.locals.clientManagers[phoneNumber];

    // IDEMPOTENT PAIRING: if a socket is already pairing and has a FRESH code,
    // return that SAME code. Tearing it down to regenerate changes the code the
    // user is entering mid-flow → WhatsApp rejects with 401 "couldn't link
    // device". Poll/retry calls MUST reuse the live code, not reset the socket.
    if (clientManager && clientManager.sock && clientManager.pairingCode &&
        clientManager.pairingCodeAt && (Date.now() - clientManager.pairingCodeAt) < 120000 &&
        !app.locals.client_ready[phoneNumber]) {
      delete app.locals.connectionLocks[phoneNumber];
      console.log(`[${phoneNumber}] [PAIR] returning existing fresh code ${clientManager.pairingCode} (idempotent — no teardown)`);
      return res.json({ success: true, code: clientManager.pairingCode, message: "Pairing code (existing)", expires_in: 180 });
    }

    if (!clientManager) {
      clientManager = new BaileysClientManager(
        phoneNumber,
        app.locals,
        app.locals.appDomainName
      );
      app.locals.clientManagers[phoneNumber] = clientManager;
    } else if (clientManager.sock && !app.locals.client_ready[phoneNumber]) {
      // Stale sock from a previous unfinished pair attempt. Without
      // teardown the same 8-char pairing code is returned every time
      // — requestPairingCode() is one-shot per socket lifetime in
      // @itsukichan/baileys (verified against README: "you must provide
      // country code … const code = await suki.requestPairingCode(number)").
      console.log(`[${phoneNumber}] [PAIR] stale sock detected — tearing down for fresh code`);
      await clientManager.resetForFreshAuth();
    }

    // 🔥 FIX: Clear any existing pairing code before starting
    clientManager.pairingCode = null;

    // Start client with pairing code mode. After resetForFreshAuth
    // sock is null, so this always runs. Proxy is resolved inside
    // startWithPairingCode() → loadProxy() (fetched from Laravel, fail-closed).
    if (!clientManager.sock) {
      await clientManager.startWithPairingCode();
    }
    
    // 🔥 FIX: Increased wait time and better polling
    const maxWaitTime = 45000; // 45 seconds (increased from 30)
    const startTime = Date.now();
    const pollInterval = 300; // Check every 300ms

    
    while (!clientManager.pairingCode && (Date.now() - startTime) < maxWaitTime) {
      await new Promise(resolve => setTimeout(resolve, pollInterval));
      
      // Check if client became ready (already connected)
      if (app.locals.client_ready[phoneNumber]) {

        delete app.locals.connectionLocks[phoneNumber];
        return res.json({
          success: false,
          message: "Client already ready",
          already_connected: true
        });
      }
      
      // Log progress every 5 seconds
      const elapsed = Date.now() - startTime;
      if (elapsed % 5000 < pollInterval) {

      }
    }
    
    // Remove connection lock
    delete app.locals.connectionLocks[phoneNumber];
    
    if (!clientManager.pairingCode) {

      
      // Clean up failed attempt
      if (clientManager.sock) {
        try {
          await clientManager.sock.end();
        } catch (e) {

        }
      }
      
      return res.status(408).json({
        success: false,
        error: "Pairing code generation timeout",
        details: `Code not generated within ${maxWaitTime/1000} seconds. Please try again.`
      });
    }

    
    res.json({
      success: true,
      code: clientManager.pairingCode,
      message: "Pairing code generated successfully",
      expires_in: 180 // Code typically expires in 3 minutes
    });
    
  } catch (error) {

    
    // Remove connection lock on error
    delete app.locals.connectionLocks[phoneNumber];
    
    res.status(500).json({
      success: false,
      error: "Failed to generate pairing code",
      details: error.message
    });
  }
}

/**
 * Get client status
 */
/**
 * BULK status — one call for many numbers.
 *
 * Laravel's /devices/check used to ask for one phone at a time, which meant a
 * workspace with 208 numbers made 208 sequential HTTP round-trips inside a
 * single web request, every 10 seconds. This reads the same in-memory maps
 * getClientStatus() reads, so it is a map lookup per number and one response.
 *
 * The caller MUST send the list of numbers it wants. We deliberately do not
 * enumerate app.locals.clients: on a bridge shared by several customers that
 * would hand every caller a list of every other tenant's connected numbers.
 *
 * POST { phones: ["919812345678", ...] }
 *   -> { ok: true, statuses: { "919812345678": { status, isReady } , ... } }
 * A number the bridge has never heard of comes back as disconnected, which is
 * the truthful answer and keeps the caller's reconciliation logic uniform.
 */
export async function getClientsStatus(req, res, app) {
  try {
    const raw = Array.isArray(req.body?.phones) ? req.body.phones : [];
    // Cap the batch so a malformed or hostile caller cannot ask for millions.
    const phones = [...new Set(raw.map((p) => String(p).replace(/\D+/g, "")).filter(Boolean))].slice(0, 1000);

    const statuses = {};
    for (const phone of phones) {
      const client = app.locals.clients[phone];
      const isReady = app.locals.client_ready[phone] || false;
      const manager = app.locals.clientManagers[phone];

      if (client && isReady) {
        statuses[phone] = { status: "connected", isReady: true };
      } else if (manager && manager.qrCode) {
        statuses[phone] = { status: "qr_ready", isReady: false };
      } else if (manager && manager.pairingCode) {
        statuses[phone] = { status: "code_ready", isReady: false };
      } else {
        statuses[phone] = { status: "disconnected", isReady: false };
      }
    }

    res.json({ ok: true, count: Object.keys(statuses).length, statuses });
  } catch (error) {
    res.status(500).json({ ok: false, error: "Failed to get clients status", details: error.message });
  }
}

export async function getClientStatus(req, res, app) {
  const phoneNumber = req.params.phoneNumber;
  
  try {
    const client = app.locals.clients[phoneNumber];
    const isReady = app.locals.client_ready[phoneNumber] || false;
    const clientManager = app.locals.clientManagers[phoneNumber];
    
    if (client && isReady) {
      res.json({
        status: "connected",
        phoneNumber: phoneNumber,
        isReady: true,
        user: client.user
      });
    } else if (clientManager && clientManager.qrCode) {
      res.json({
        status: "qr_ready",
        phoneNumber: phoneNumber,
        isReady: false,
        qr: clientManager.qrCode
      });
    } else if (clientManager && clientManager.pairingCode) {
      res.json({
        status: "code_ready",
        phoneNumber: phoneNumber,
        isReady: false,
        code: clientManager.pairingCode
      });
    } else {
      res.json({
        status: "disconnected",
        phoneNumber: phoneNumber,
        isReady: false
      });
    }
  } catch (error) {

    res.status(500).json({
      error: "Failed to get client status",
      details: error.message
    });
  }
}

/**
 * Terminate client connection
 */
export async function terminateClient(req, res, app) {
  const phoneNumber = req.params.phoneNumber;
  
  try {

    
    const clientManager = app.locals.clientManagers[phoneNumber];
    
    if (clientManager) {
      await clientManager.logout();
      delete app.locals.clientManagers[phoneNumber];
      delete app.locals.connectionLocks[phoneNumber];

      
      res.json({
        message: "Client terminated successfully",
        phoneNumber: phoneNumber,
        status: "terminated"
      });
    } else {
      res.json({
        message: "Client not found or already terminated",
        phoneNumber: phoneNumber,
        status: "not_found"
      });
    }
  } catch (error) {

    res.status(500).json({
      error: "Failed to terminate client",
      details: error.message
    });
  }
}

/**
 * Check connection status
 */
/**
 * Check connection status and cleanup if disconnected
 */
export async function checkConnection(req, res, app) {
  const phoneNumber = req.params.phoneNumber;
  
  try {

    
    const client = app.locals.clients[phoneNumber];
    const isReady = app.locals.client_ready[phoneNumber] || false;
    const clientManager = app.locals.clientManagers[phoneNumber];
    
    if (client && isReady) {
      // Client is connected and ready
      res.json({
        status: "CONNECTED",
        message: "Device is connected",
        phoneNumber: phoneNumber,
        user: client.user
      });
    } else {
      // READ-ONLY. This used to log the device out of WhatsApp and delete its
      // session folder whenever it was not "ready" at the moment of the check:
      // every device mid-reconnect (500 / 408 / 428 / network blip) and every
      // device in the minutes after a Node restart. A status check across many
      // numbers at the wrong moment unlinked all of them. A linked device now
      // stays linked and keeps reconnecting until WhatsApp logs it out (401)
      // or the user clicks Disconnect (terminate-client).
      const reconnecting = !!(clientManager && clientManager.shouldStayConnected);

      res.json({
        status: "NOT_CONNECTED",
        message: reconnecting
          ? "Device is reconnecting. Session kept."
          : "Device is not connected. Session kept.",
        reconnecting,
        phoneNumber: phoneNumber,
        cleaned: false
      });
    }
  } catch (error) {
    console.error(`❌ Error checking connection for ${phoneNumber}:`, error);
    res.status(500).json({
      error: "Failed to check connection",
      details: error.message
    });
  }
}

/**
 * Get contacts from WhatsApp
 */
export async function getContacts(req, res, app) {
  const phoneNumber = req.params.phoneNumber;
  
  try {
    console.log(`📇 Get contacts request for: ${phoneNumber}`);
    
    const client = app.locals.clients[phoneNumber];
    const isReady = app.locals.client_ready[phoneNumber];
    
    if (!client || !isReady) {
      return res.status(400).json({
        error: "Client not connected",
        phoneNumber: phoneNumber
      });
    }
    
    // Get contacts from store
    const clientManager = app.locals.clientManagers[phoneNumber];
    if (!clientManager || !clientManager.store) {
      return res.status(400).json({
        error: "Store not available",
        phoneNumber: phoneNumber
      });
    }
    
    const contacts = clientManager.store.contacts;
    
    res.json({
      message: "Contacts retrieved successfully",
      phoneNumber: phoneNumber,
      contacts: contacts || {}
    });
    
  } catch (error) {
    console.error(`❌ Error getting contacts for ${phoneNumber}:`, error);
    res.status(500).json({
      error: "Failed to get contacts",
      details: error.message
    });
  }
}