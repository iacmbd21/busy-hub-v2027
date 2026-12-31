<section class="operations-grid">
        <div class="operations-column operations-left">
          <article class="operations-card rbac-card" id="access-control">
            <h2>Role-Based Access Control</h2>
            <div class="role-counts">
              <div class="role-count role-admin"><small>Admins</small><strong><?= 5 ?></strong><span>Users</span></div>
              <div class="role-count role-manager"><small>Managers</small><strong>12</strong><span>Users</span></div>
              <div class="role-count role-editor"><small>Editors</small><strong>20</strong><span>Users</span></div>
              <div class="role-count role-viewer"><small>Viewers</small><strong>56</strong><span>Users</span></div>
            </div>
            <h3>Permissions</h3>
            <div class="permission-list">
              <div class="permission-row"><span class="permission-label"><i class="bi bi-check-lg"></i>Read Access</span><label class="permission-switch"><input type="checkbox" checked><span></span></label></div>
              <div class="permission-row"><span class="permission-label"><i class="bi bi-check-lg"></i>Write Access</span><label class="permission-switch"><input type="checkbox" checked><span></span></label></div>
              <div class="permission-row"><span class="permission-label"><i class="bi bi-check-lg"></i>Admin Access</span><label class="permission-switch"><input type="checkbox"><span></span></label></div>
            </div>
          </article>

          <article class="operations-card data-card" id="reports">
            <div class="card-heading"><h2>Data Overview</h2><button type="button" class="card-menu" aria-label="More options"><i class="bi bi-three-dots"></i></button></div>
            <div class="data-summary">
              <div><i class="bi bi-person-fill active-icon"></i><span>Active Sessions</span><strong>128</strong></div>
              <div><i class="bi bi-bar-chart-fill tasks-icon"></i><span>Tasks Completed</span><strong>547</strong></div>
              <div><i class="bi bi-exclamation-triangle-fill alerts-icon"></i><span>Alerts</span><strong>15</strong></div>
            </div>
            <div class="data-table-wrap">
              <table class="data-table">
                <thead><tr><th>User</th><th>Role</th><th>Action</th><th>Status</th><th>Timestamp</th></tr></thead>
                <tbody>
                  <tr><td><i class="bi bi-person-fill"></i>jdoe</td><td>Admin</td><td>Updated Settings</td><td><span class="success-dot"></span>Success</td><td>Today, 10:45 AM</td></tr>
                  <tr><td><i class="bi bi-person-fill"></i>mwilson</td><td>Manager</td><td>Added New User</td><td><span class="success-dot"></span>Success</td><td>Today, 09:30 AM</td></tr>
                  <tr><td><i class="bi bi-person-fill"></i>skumar</td><td>Editor</td><td>Edited Document</td><td><span class="success-dot"></span>Success</td><td>Yesterday, 04:15 PM</td></tr>
                  <tr><td><i class="bi bi-person-fill"></i>rchen</td><td>Viewer</td><td>Login Attempt</td><td><span class="failed-dot"></span>Failed</td><td>Yesterday, 08:22 AM</td></tr>
                </tbody>
              </table>
            </div>
          </article>
        </div>

        <div class="operations-column operations-right">
          <article class="operations-card activity-card" id="analytics">
            <h2>User Activity</h2>
            <div class="metric-title">Online Users</div>
            <div class="metric-value"><strong>324</strong><span><i class="bi bi-caret-up-fill"></i>4.5% Today</span></div>
            <div class="chart chart-line">
              <svg viewBox="0 0 300 80" preserveAspectRatio="none" aria-label="Online user activity chart">
                <defs>
                  <linearGradient id="lineFill" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#3b82f6" stop-opacity=".38"/><stop offset="100%" stop-color="#3b82f6" stop-opacity=".02"/></linearGradient>
                </defs>
                <path class="area" d="M0 72 L20 65 L42 57 L64 60 L86 69 L108 53 L130 44 L152 37 L174 27 L196 16 L218 9 L240 20 L262 8 L282 4 L300 0 L300 80 L0 80 Z"/>
                <polyline points="0,72 20,65 42,57 64,60 86,69 108,53 130,44 152,37 174,27 196,16 218,9 240,20 262,8 282,4 300,0"/>
                <g class="chart-dots"><circle cx="0" cy="72" r="2"/><circle cx="42" cy="57" r="2"/><circle cx="86" cy="69" r="2"/><circle cx="130" cy="44" r="2"/><circle cx="174" cy="27" r="2"/><circle cx="218" cy="9" r="2"/><circle cx="262" cy="8" r="2"/><circle cx="300" cy="0" r="2"/></g>
              </svg>
            </div>
          </article>

          <article class="operations-card performance-card">
            <h2>System Performance</h2>
            <div class="metric-title">CPU <span>1.25%</span></div>
            <div class="metric-title network-title">Network <span>1.5 Gbps</span></div>
            <div class="chart chart-area">
              <svg viewBox="0 0 300 88" preserveAspectRatio="none" aria-label="System performance chart">
                <defs>
                  <linearGradient id="blueArea" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#38bdf8" stop-opacity=".4"/><stop offset="100%" stop-color="#38bdf8" stop-opacity=".02"/></linearGradient>
                  <linearGradient id="cyanArea" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#0ea5e9" stop-opacity=".35"/><stop offset="100%" stop-color="#0ea5e9" stop-opacity=".02"/></linearGradient>
                </defs>
                <path class="performance-blue" d="M0 76 L25 68 L50 72 L75 55 L100 62 L125 49 L150 57 L175 35 L200 43 L225 26 L250 32 L275 18 L300 10 L300 88 L0 88 Z"/>
                <path class="performance-cyan" d="M0 82 L25 77 L50 64 L75 71 L100 58 L125 69 L150 51 L175 66 L200 46 L225 56 L250 44 L275 52 L300 38 L300 88 L0 88 Z"/>
                <polyline class="performance-line" points="0,82 25,77 50,64 75,71 100,58 125,69 150,51 175,66 200,46 225,56 250,44 275,52 300,38"/>
                <g class="chart-dots cyan-dots"><circle cx="0" cy="82" r="2"/><circle cx="25" cy="77" r="2"/><circle cx="50" cy="64" r="2"/><circle cx="75" cy="71" r="2"/><circle cx="100" cy="58" r="2"/><circle cx="125" cy="69" r="2"/><circle cx="150" cy="51" r="2"/><circle cx="175" cy="66" r="2"/><circle cx="200" cy="46" r="2"/><circle cx="225" cy="56" r="2"/><circle cx="250" cy="44" r="2"/><circle cx="275" cy="52" r="2"/><circle cx="300" cy="38" r="2"/></g>
              </svg>
            </div>
          </article>
        </div>
      </section>
