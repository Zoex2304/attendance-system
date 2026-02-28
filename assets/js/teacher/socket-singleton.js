/**
 * Socket Singleton - Ensures only one Socket.IO connection is created
 */
(function() {
    // Store original io function
    if (typeof io !== 'undefined') {
        // Store a reference to the original connection
        let socketInstance = null;
        
        // Override the io function
        const originalIo = io;
        window.io = function(url, options) {
            if (!socketInstance) {
                console.log('[Socket Singleton] Creating new Socket.IO instance');
                socketInstance = originalIo(url, options);
            } else {
                console.log('[Socket Singleton] Reusing existing Socket.IO instance');
            }
            return socketInstance;
        };
        
        // Copy properties from the original io object
        for (let prop in originalIo) {
            if (originalIo.hasOwnProperty(prop)) {
                window.io[prop] = originalIo[prop];
            }
        }
        
        console.log('[Socket Singleton] Socket.IO singleton wrapper initialized');
    } else {
        console.warn('[Socket Singleton] Socket.IO not available yet');
    }
})();