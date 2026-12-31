<style>
.vp * {
  box-sizing: border-box;
}
.vp {
  margin: 0;
  background: #f4f6fa;
  color: #192c40;
  font:
    14px/1.6 -apple-system,
    BlinkMacSystemFont,
    "PingFang SC",
    "Microsoft Yahei",
    sans-serif;
  font-variant-numeric: tabular-nums;
  --g: #087b68;
  --line: #e4e9ef;
  --muted: #637489;
}
.vp button,
.vp input,
.vp select,
.vp textarea {
  font: inherit;
  color: inherit;
  border: 1px solid #d6dee6;
  background: white;
  border-radius: 7px;
  min-width: 0;
  padding: 8px 11px;
  line-height: 20px;
}
.vp button,
.vp select {
  cursor: pointer;
}
.vp button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  white-space: nowrap;
  font-weight: 500;
  transition: 0.15s;
}
.vp button:hover {
  border-color: var(--g);
  color: var(--g);
  background: #f0faf7;
}
.vp button:disabled {
  opacity: 0.52;
  cursor: not-allowed;
}
.vp input:focus,
.vp select:focus,
.vp textarea:focus,
.vp button:focus-visible {
  outline: 3px solid #19a38425;
  border-color: #189a80;
}
.vp input::placeholder,
.vp textarea::placeholder {
  color: #92a0af;
}
.vp input,
.vp textarea,
.vp label select {
  width: 100%;
}
.vp textarea {
  resize: vertical;
  min-height: 88px;
}
.vp svg {
  width: 18px;
  height: 18px;
  flex-shrink: 0;
  vertical-align: middle;
}
.vp .primary,
.vp .primary:hover {
  color: white;
  background: var(--g);
  border-color: var(--g);
  padding-inline: 19px;
}
.vp .primary:hover {
  background: #056350;
}
.vp .danger,
.vp .danger:hover {
  background: #bd4a3e;
  color: white;
  border-color: #bd4a3e;
}
.vp .link {
  color: var(--g);
  padding: 3px;
  border: 0;
  background: none;
}
.vp .tiny {
  font-size: 12px;
  padding: 4px 8px;
}
.vp h1,
.vp h2,
.vp h3,
.vp p {
  margin: 0;
}
.vp h1 {
  font-size: 23px;
  letter-spacing: 0.3px;
}
.vp h2 {
  font-size: 17px;
}
.vp h3 {
  font-size: 15px;
}
.vp p,
.vp small,
.vp .muted,
.vp label,
.vp dt {
  color: var(--muted);
}
.vp small {
  font-size: 12px;
}
.vp p {
  font-size: 13px;
}
.vp .row,
.vp .between,
.vp .actions,
.vp .tools,
.vp .fields,
.vp header,
.vp nav,
.vp .tabs {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}
.vp .between,
.vp header {
  justify-content: space-between;
}
.vp .actions {
  justify-content: flex-end;
}
.vp .fields {
  align-items: flex-end;
  gap: 14px;
}
.vp .fields label {
  flex: 1;
  min-width: 138px;
}
.vp label {
  font-size: 13px;
  display: grid;
  gap: 6px;
}
.vp label input,
.vp label select,
.vp label textarea {
  font-size: 14px;
  color: #192c40;
}
.vp .stack {
  display: grid;
  gap: 16px;
  min-width: 0;
}
.vp .dot {
  display: inline-block;
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: currentColor;
}
.vp header {
  padding: 16px 25px;
  background: white;
  border-bottom: 1px solid var(--line);
}
.vp .logo,
.vp .coin {
  display: grid;
  place-items: center;
  background: var(--g);
  color: white;
  width: 35px;
  height: 35px;
  border-radius: 10px;
}
.vp .logo svg {
  width: 23px;
  height: 23px;
}
.vp header b {
  font-size: 17px;
}
.vp header .brand {
  gap: 12px;
}
.vp .sep {
  width: 1px;
  height: 20px;
  background: #dce1e6;
  margin: 0 6px;
}
.vp .layout {
  display: grid;
  grid-template-columns: 182px minmax(0, 1fr);
  min-height: calc(100vh - 70px);
}
.vp nav {
  background: #fff;
  align-content: flex-start;
  align-items: stretch;
  flex-direction: column;
  border-right: 1px solid var(--line);
  padding: 15px 11px;
  gap: 3px;
}
.vp nav button {
  width: 100%;
  justify-content: flex-start;
  gap: 12px;
  border: 0;
  padding: 12px 15px;
  color: #46596d;
}
.vp nav small {
  padding: 13px 15px 5px;
  letter-spacing: 1px;
}
.vp nav .sel,
.vp .sel {
  background: #e3f5ef;
  color: #076e5d;
  font-weight: 600;
}
.vp main {
  min-width: 0;
  padding: 24px clamp(16px, 2.4vw, 40px) 46px;
}
.vp .content {
  max-width: 1220px;
  margin: auto;
}
.vp .tabs {
  gap: 24px;
  border-bottom: 1px solid #dde4ec;
}
.vp .tabs button {
  padding: 10px 0 12px;
  color: var(--muted);
  background: none;
  border: none;
  border-bottom: 3px solid transparent;
  border-radius: 0;
}
.vp .tabs .sel {
  color: var(--g);
  border-color: var(--g);
}
.vp .panel {
  background: white;
  border: 1px solid var(--line);
  border-radius: 12px;
  padding: 21px 23px;
  box-shadow: 0 2px 4px #21384a04;
  min-width: 0;
}
.vp .panel > .between:first-child {
  margin-bottom: 3px;
}
.vp .tag {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 3px 9px;
  border-radius: 5px;
  background: #e5f6ef;
  color: #08765d;
  font-size: 12px;
  white-space: nowrap;
  font-weight: 500;
}
.vp .amber {
  color: #a6610b;
  background: #fff2dc;
}
.vp .gray {
  background: #edf1f6;
  color: #5a6c7f;
}
.vp .blue {
  color: #3064ae;
  background: #eaf2ff;
}
.vp .metrics {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(125px, 1fr));
  gap: 16px;
  padding: 19px 0;
  border-bottom: 1px solid var(--line);
  border-top: 1px solid var(--line);
}
.vp .metrics > div {
  border-left: 1px solid var(--line);
  padding-left: 22px;
}
.vp .metrics > div:first-child {
  padding: 0;
  border: 0;
}
.vp .metrics b {
  display: block;
  font-size: clamp(21px, 2vw, 29px);
  line-height: 1.35;
  margin-top: 6px;
  letter-spacing: -0.6px;
}
.vp .green,
.vp .metrics > div:last-child b {
  color: var(--g);
}
.vp .note,
.vp .alert {
  padding: 12px 15px;
  border-radius: 7px;
  font-size: 13px;
  background: #eff6fc;
  color: #36587b;
  overflow-wrap: anywhere;
}
.vp .alert {
  background: #fff6e6;
  color: #965812;
}
.vp .steps {
  display: flex;
  gap: 6px;
  align-items: flex-start;
  padding: 12px 0;
}
.vp .step {
  flex: 1;
  position: relative;
  display: grid;
  justify-items: center;
  gap: 5px;
  text-align: center;
}
.vp .step:before {
  content: "";
  position: absolute;
  top: 11px;
  width: calc(100% - 24px);
  left: calc(-50% + 9px);
  border-top: 2px solid #dce5eb;
}
.vp .step:first-child:before {
  display: none;
}
.vp .step i {
  font-style: normal;
  display: grid;
  place-items: center;
  background: #edf2f6;
  color: #788897;
  width: 24px;
  height: 24px;
  border-radius: 50%;
  font-size: 12px;
}
.vp .done i {
  color: #fff;
  background: var(--g);
}
.vp .done:before {
  border-color: #4db69e;
}
.vp .current i {
  background: #fff;
  border: 2px solid var(--g);
  color: var(--g);
  box-shadow: 0 0 0 4px #dff4ee;
}
.vp .current:before {
  border-color: #63bea9;
}
.vp .current {
  color: var(--g);
}
.vp .details {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 295px), 1fr));
  gap: 14px 28px;
}
.vp .pair {
  display: flex;
  align-items: baseline;
  gap: 12px;
  overflow-wrap: anywhere;
  min-width: 0;
}
.vp .pair > span:first-child {
  color: var(--muted);
  min-width: 87px;
  font-size: 13px;
}
.vp .pair .link {
  vertical-align: middle;
  color: #708497;
}
.vp .pair svg {
  width: 15px;
  height: 15px;
}
.vp .line {
  height: 1px;
  background: var(--line);
}
.vp .scroll {
  overflow: auto;
}
.vp table {
  width: 100%;
  border-collapse: collapse;
  white-space: nowrap;
  text-align: left;
  font-size: 13px;
}
.vp th,
.vp td {
  padding: 13px 14px;
  border-bottom: 1px solid #ebeff3;
}
.vp th {
  font-weight: 500;
  background: #f6f8fb;
  color: #657689;
}
.vp tr:hover td {
  background: #fafcfd;
}
.vp .empty {
  text-align: center;
  padding: 40px 10px;
  color: var(--muted);
}
.vp .empty svg {
  width: 36px;
  height: 36px;
  margin-bottom: 12px;
}
.vp .empty button {
  margin-top: 14px;
}
.vp .ticket {
  border-left: 2px solid #dce5eb;
  padding-left: 17px;
  margin-left: 6px;
}
.vp .bubble {
  padding: 12px 14px;
  background: #f3f6fa;
  border-radius: 9px;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}
.vp .mine {
  background: #e5f7ef;
}
.vp .thumb {
  width: 72px;
  height: 72px;
  object-fit: cover;
  border-radius: 7px;
}
.vp .photo {
  max-width: 100%;
  max-height: 55vh;
  object-fit: contain;
}
.vp .progress {
  height: 6px;
  background: #e0e9ed;
  border-radius: 6px;
  overflow: hidden;
}
.vp .progress i {
  display: block;
  background: var(--g);
  height: 100%;
}
.vp .subtle {
  background: #f5f8fa;
  border-radius: 8px;
  padding: 16px;
}
.vp .amount {
  font-size: 30px;
  font-weight: 650;
}
.vp .ok {
  background: #e7f7f1;
  color: var(--g);
  padding: 14px;
  border-radius: 9px;
}
.vp .wrap {
  overflow-wrap: anywhere;
}
.vp .warn {
  color: #b64837;
}
@media (max-width: 980px) {
  .vp .layout {
    grid-template-columns: 150px minmax(0, 1fr);
  }
  .vp nav button {
    padding: 11px 8px;
  }
  .vp .panel {
    padding: 17px;
  }
  .vp .fields label {
    min-width: 165px;
  }
  .vp .tabs {
    gap: 15px;
  }
}
@media (max-width: 760px) {
  .vp .layout {
    display: block;
  }
  .vp nav {
    flex-direction: row;
    flex-wrap: nowrap;
    overflow: auto;
    padding: 7px;
    position: sticky;
    top: 0;
    z-index: 2;
    border-bottom: 1px solid var(--line);
  }
  .vp nav button {
    flex: none;
    width: auto;
    padding: 9px 12px;
    gap: 6px;
  }
  .vp nav small,
  .vp header .sep,
  .vp header .muted {
    display: none;
  }
    .vp header {
    padding: 10px 12px;
  }
  .vp header b {
    font-size: 16px;
  }
  .vp main {
    padding: 16px 11px;
  }
  .vp .tabs {
    gap: 11px;
  }
  .vp .tabs button {
    font-size: 13px;
  }
  .vp .fields label {
    min-width: 100%;
  }
  .vp .metrics {
    gap: 8px;
    grid-template-columns: repeat(3, 1fr);
  }
  .vp .metrics > div {
    padding-left: 8px;
  }
  .vp .metrics b {
    font-size: 17px;
  }
  .vp .metrics p {
    font-size: 12px;
  }
  .vp .step small {
    font-size: 10px;
  }
  .vp .step {
    font-size: 12px;
  }
  .vp .panel {
    padding: 15px;
  }
  .vp .actions {
    gap: 7px;
  }
  .vp .pair {
    font-size: 13px;
    gap: 4px;
  }
  .vp .pair > span:first-child {
    min-width: 78px;
  }
  .vp .details {
    grid-template-columns: 1fr;
  }
  .vp .row {
    gap: 7px;
  }
  .vp h1 {
    font-size: 21px;
  }
  .vp .primary {
    padding-inline: 14px;
  }
}

.vp [v-cloak],
.vp[v-cloak] {
  display: none;
}
.vp {
  min-height: 100vh;
}
.vp .stack {
  grid-template-columns: minmax(0, 1fr);
}
.vp .panel {
  align-content: start;
}
.vp .fields .wide {
  flex: 1.6;
}
.vp .joint {
  display: flex;
}
.vp .joint select {
  width: auto;
  max-width: 48%;
  border-radius: 7px 0 0 7px;
}
.vp .joint input {
  border-radius: 0 7px 7px 0;
}
.vp button {
  transition: background 0.15s;
}
.vp .shade {
  position: fixed;
  inset: 0;
  z-index: 1900;
  background: #0e223653;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 12px;
}
.vp .dialog {
  padding: 24px;
  width: min(490px, 100%);
  background: #fff;
  max-height: 92vh;
  overflow: auto;
  border-radius: 12px;
}
.vp .dialog .actions {
  padding-top: 14px;
  border-top: 1px solid var(--line);
}
.vp .dialog textarea {
  min-height: 96px;
}
.vp a {
  color: var(--g);
  text-decoration: none;
}
.vp .progress i {
  display: block;
}
.vp .dialog .photo {
  display: block;
  max-width: 100%;
  margin: auto;
}
.vp .pair {
  align-items: center;
}
.vp .pair > span {
  min-width: 0;
}
.vp .pair .link {
  vertical-align: middle;
}
.vp .wrap {
  white-space: pre-wrap;
  overflow-wrap: anywhere;
  max-width: 100%;
}
.vp table .wrap {
  width: 230px;
}
.vp .el-loading-mask {
  position: fixed;
  z-index: 1950;
}
.vp .btns {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}
.vp .danger {
  color: white;
  background: #ad3d35;
}
.vp .notice {
  font-size: 13px;
  color: var(--muted);
}
.vp .steps {
  min-width: 0;
}
.vp .step {
  min-width: 0;
}
.vp .tag {
  max-width: 100%;
  white-space: normal;
}
.vp .vp-file {
  display: none;
}
@media (max-width: 760px) {
  .vp .fields label {
    min-width: 100%;
  }
  .vp .dialog {
    padding: 15px;
  }
  .vp .metrics {
    grid-template-columns: repeat(auto-fit, minmax(85px, 1fr));
  }
}
.vp .drawer {
  width: min(640px, 100%);
  margin-left: auto;
  height: 97vh;
  max-height: 97vh;
}
</style>
