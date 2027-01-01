import { describe, it, expect, vi } from "vitest";
import { projectRequest, projectTitle, validProject } from "../../src/lib/MoodleProjects.js";

describe("Moodle project storage", () => {
    it("validates basic simulation structure and filename", () => {
        expect(projectTitle("  réseau.btsim ")).toBe("réseau");
        expect(projectTitle(" ")).toBe("simulation");
        expect(validProject({version:7,objects:[{type:"Computer"}]})).toBe(true);
        expect(validProject({version:7,objects:[null]})).toBe(false);
        expect(validProject({objects:[]})).toBe(false);
        expect(validProject({version:7,objects:Array(2001).fill({})})).toBe(false);
    });
    it("sends a write only to the configured Moodle API, with session and sesskey", async () => {
        const request = vi.fn(async () => new Response('{"saved":true}', {headers:{"content-type":"application/json"}}));
        expect(await projectRequest("save",{courseid:42,sesskey:"test",payload:"{}"},true,request)).toEqual({saved:true});
        const [url, options] = request.mock.calls[0];
        expect(url.origin).toBe("https://enseignement.techno-melh.xyz");
        expect(url.searchParams.get("action")).toBe("save");
        expect(url.searchParams.has("sesskey")).toBe(false);
        expect(options.method).toBe("POST");
        expect(options.credentials).toBe("include");
        expect(options.body.get("sesskey")).toBe("test");
    });
    it("requires authentication and rejects non-JSON responses", async () => {
        const unauth = async () => new Response('{"error":"login"}',{status:401,headers:{"content-type":"application/json"}});
        await expect(projectRequest("list",{courseid:42},false,unauth)).rejects.toMatchObject({code:"login"});
        const html = async () => new Response("<html>",{headers:{"content-type":"text/html"}});
        await expect(projectRequest("list",{courseid:42},false,html)).rejects.toThrow("unavailable");
    });
});

describe("Activity-scoped storage", () => {
    it("routes activity saves to the module, not the general course library", async () => {
        const request = vi.fn(async () => new Response('{"saved":true}', {headers:{"content-type":"application/json"}}));
        await projectRequest("save", {courseid:42,cmid:123,sesskey:"test",payload:"{}"}, true, request);
        const [url, options] = request.mock.calls[0];
        expect(url.pathname).toBe("/mod/pingpong/api.php");
        expect(options.body.get("cmid")).toBe("123");
        expect(options.body.get("courseid")).toBe("42");
    });
    it("routes lookups by the same module ID, leaving the course-only route unchanged", async () => {
        const request = vi.fn(async () => new Response('{"projects":[]}', {headers:{"content-type":"application/json"}}));
        await projectRequest("list", {courseid:42,cmid:123}, false, request);
        expect(request.mock.calls[0][0].searchParams.get("cmid")).toBe("123");
        expect(request.mock.calls[0][0].pathname).toBe("/mod/pingpong/api.php");
        await projectRequest("list", {courseid:42}, false, request);
        expect(request.mock.calls[1][0].pathname).toBe("/local/pingpong/projects_api.php");
    });
});
