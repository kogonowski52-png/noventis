"""Loopback STARTTLS fixture. Accepts synthetic example.test recipients only."""

import argparse
import json
import re
import socketserver
import ssl
from email import policy
from email.parser import BytesParser
from pathlib import Path

parser = argparse.ArgumentParser()
parser.add_argument("port", type=int)
parser.add_argument("certificate")
parser.add_argument("private_key")
parser.add_argument("messages", type=Path)
args = parser.parse_args()
tls = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
tls.load_cert_chain(args.certificate, args.private_key)


class SMTP(socketserver.BaseRequestHandler):
    def handle(self):
        connection = self.request
        connection.settimeout(10)
        transport = connection.makefile("rb")
        encrypted = False
        envelope = []
        connection.sendall(b"220 loopback SMTP test\r\n")
        while command := transport.readline(16384):
            verb = command.split(maxsplit=1)[0].upper()
            if verb in (b"EHLO", b"HELO"):
                reply = b"250-loopback\r\n250 SIZE 30000000\r\n" if encrypted else b"250-loopback\r\n250 STARTTLS\r\n"
            elif verb == b"STARTTLS":
                connection.sendall(b"220 Proceed\r\n")
                transport.close()
                connection = tls.wrap_socket(connection, server_side=True)
                transport = connection.makefile("rb")
                encrypted = True
                continue
            elif verb == b"MAIL":
                envelope.clear()
                reply = b"250 Accepted\r\n" if encrypted else b"530 TLS required\r\n"
            elif verb == b"RCPT":
                match = re.fullmatch(rb"RCPT TO:<([^<>\s]+@example\.test)>\r\n", command, flags=re.IGNORECASE)
                if not match or match[1].startswith(b"reject-") or not encrypted:
                    reply = b"550 5.1.1 Synthetic rejection\r\n"
                else:
                    envelope.append(match[1].decode("ascii"))
                    reply = b"250 Accepted\r\n"
            elif verb == b"DATA" and envelope:
                connection.sendall(b"354 End with dot\r\n")
                message = []
                while line := transport.readline(16384):
                    if line == b".\r\n":
                        break
                    message.append(line[1:] if line.startswith(b"..") else line)
                record = BytesParser(policy=policy.default).parsebytes(b"".join(message))
                with args.messages.open("a", encoding="utf-8") as output:
                    output.write(json.dumps({
                        "envelope": envelope, "from": str(record["From"]),
                        "to": str(record["To"]), "cc": str(record["Cc"] or ""),
                        "bcc": str(record["Bcc"] or ""), "subject": str(record["Subject"]),
                    }) + "\n")
                if envelope[0].startswith("drop-"):
                    transport.close()
                    connection.close()
                    return
                reply = b"250 Stored in local fixture\r\n"
            elif verb == b"QUIT":
                connection.sendall(b"221 Bye\r\n")
                return
            else:
                reply = b"250 OK\r\n"
            connection.sendall(reply)


with socketserver.TCPServer(("127.0.0.1", args.port), SMTP) as server:
    server.serve_forever()
